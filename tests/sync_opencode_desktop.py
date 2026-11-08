import sqlite3
import json
import os
import re
import time
import secrets

db_path = r'C:\Users\rizky\.local\share\opencode\opencode.db'
transcript_path = r'C:\Users\rizky\.gemini\antigravity\brain\f358cc9f-99e0-42d6-90ca-8d433062b110\.system_generated\logs\transcript_full.jsonl'
workspace = r'C:/Users/rizky/Documents/Projek PBW Scam Gak'
project_id = '876d663244ceb41f005b1cd8fb6d1f5cc3b91025'
session_id = 'ses_0192841679305scamgak'

print(f"Connecting to OpenCode DB at: {db_path}")
conn = sqlite3.connect(db_path)
cur = conn.cursor()

# Ensure project exists and update time_active
now_ms = int(time.time() * 1000)
cur.execute('''
UPDATE project SET time_active = ?, time_updated = ? WHERE id = ?
''', (now_ms, now_ms, project_id))

# Parse transcript
raw_events = []
with open(transcript_path, 'r', encoding='utf-8', errors='ignore') as f:
    for line in f:
        line = line.strip()
        if not line:
            continue
        try:
            raw_events.append(json.loads(line))
        except Exception:
            continue

print(f"Total raw events parsed: {len(raw_events)}")

# Collect turns
turns = []
cur_user = None
cur_asst_parts = []
cur_tools = set()

for ev in raw_events:
    src = ev.get('source')
    mtype = ev.get('type')
    c = ev.get('content') or ''
    tools = ev.get('tool_calls') or []

    for t in tools:
        if isinstance(t, dict) and 'name' in t:
            cur_tools.add(t['name'])

    if mtype == 'USER_INPUT' or src == 'USER_EXPLICIT':
        if cur_user or cur_asst_parts:
            turns.append({
                'user': cur_user,
                'asst': "\n\n".join(cur_asst_parts),
                'tools': list(cur_tools)
            })
            cur_asst_parts = []
            cur_tools = set()

        m = re.search(r'<USER_REQUEST>(.*?)</USER_REQUEST>', c, re.DOTALL)
        cur_user = m.group(1).strip() if m else c.strip()
    elif src == 'MODEL':
        if c and not c.startswith('Created At:') and not c.startswith('Command exited') and not c.startswith('Showing lines') and not c.startswith('Made 1 replacement') and not c.startswith('Created file') and not c.startswith('Task id'):
            cur_asst_parts.append(c.strip())

if cur_user or cur_asst_parts:
    turns.append({
        'user': cur_user,
        'asst': "\n\n".join(cur_asst_parts),
        'tools': list(cur_tools)
    })

print(f"Total conversational turns: {len(turns)}")

# Delete existing session records in DB
cur.execute('DELETE FROM session_message WHERE session_id = ?', (session_id,))
cur.execute('DELETE FROM session_v2 WHERE id = ?', (session_id,))

# Insert into session_v2
start_time_ms = now_ms - (86400 * 1000)
cur.execute('''
INSERT INTO session_v2 (
    id, project_id, slug, directory, title, version,
    cost, tokens_input, tokens_output, tokens_reasoning, tokens_cache_read, tokens_cache_write,
    time_created, time_updated, time_viewed
) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
''', (
    session_id, project_id, 'scamgak-pengembangan-evaluasi', workspace,
    'Scam Gak? — Pengembangan, Dark Mode & Evaluasi', '1.0.0',
    0.0, 0, 0, 0, 0, 0,
    start_time_ms, now_ms, now_ms
))

# Insert alternating messages into session_message
seq = 1
export_messages = []

for i, turn in enumerate(turns):
    turn_time = start_time_ms + (i * 120000)

    # 1. User Message
    if turn['user']:
        u_msg_id = f"msg_{secrets.token_hex(12)}"
        u_data = {
            "id": u_msg_id,
            "sessionID": session_id,
            "type": "user",
            "text": turn['user'],
            "time": {"created": turn_time}
        }
        cur.execute('''
        INSERT INTO session_message (id, session_id, type, seq, time_created, time_updated, data)
        VALUES (?, ?, ?, ?, ?, ?, ?)
        ''', (u_msg_id, session_id, 'user', seq, turn_time, turn_time, json.dumps(u_data)))
        export_messages.append(u_data)
        seq += 1

    # 2. Assistant Message
    asst_text = turn['asst']
    if not asst_text and turn['tools']:
        asst_text = f"*[Menjalankan alat: {', '.join(turn['tools'])}]*"
    elif turn['tools'] and asst_text:
        asst_text = f"*[Menjalankan alat: {', '.join(turn['tools'])}]*\n\n" + asst_text

    if asst_text:
        a_msg_id = f"msg_{secrets.token_hex(12)}"
        asst_time = turn_time + 45000
        a_data = {
            "id": a_msg_id,
            "sessionID": session_id,
            "type": "assistant",
            "agent": "build",
            "model": {
                "id": "claude-3-5-sonnet",
                "providerID": "anthropic"
            },
            "content": [
                {
                    "type": "text",
                    "text": asst_text
                }
            ],
            "time": {
                "created": asst_time,
                "completed": asst_time
            }
        }
        cur.execute('''
        INSERT INTO session_message (id, session_id, type, seq, time_created, time_updated, data)
        VALUES (?, ?, ?, ?, ?, ?, ?)
        ''', (a_msg_id, session_id, 'assistant', seq, asst_time, asst_time, json.dumps(a_data)))
        export_messages.append(a_data)
        seq += 1

conn.commit()
print(f"Successfully inserted {seq - 1} messages into session_message table!")

# Verify in DB
cur.execute('SELECT count(*) FROM session_message WHERE session_id = ?', (session_id,))
print(f"Verified count in DB: {cur.fetchone()[0]}")

cur.execute('SELECT seq, type, length(data) FROM session_message WHERE session_id = ? ORDER BY seq ASC LIMIT 6', (session_id,))
print("Sample rows in DB:")
for r in cur.fetchall():
    print(f"  Seq {r[0]} [{r[1]}] data len={r[2]}")

conn.close()

# Also save to .opencode/opencode-desktop-session.json
export_file = os.path.join(r'C:\Users\rizky\Documents\Projek PBW Scam Gak\.opencode', 'opencode-desktop-session.json')
with open(export_file, 'w', encoding='utf-8') as f:
    json.dump({
        "info": {
            "id": session_id,
            "projectID": project_id,
            "title": "Scam Gak? — Pengembangan, Dark Mode & Evaluasi",
            "cost": 0,
            "tokens": {"input": 0, "output": 0, "reasoning": 0, "cache": {"read": 0, "write": 0}},
            "time": {"created": start_time_ms, "updated": now_ms},
            "location": {"directory": workspace}
        },
        "messages": export_messages
    }, f, ensure_ascii=False, indent=2)

print(f"Synchronized export file: {export_file}")
