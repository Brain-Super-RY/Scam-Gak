import json
import os
import re
import time
import subprocess
import secrets

transcript_path = r'C:\Users\rizky\.gemini\antigravity\brain\f358cc9f-99e0-42d6-90ca-8d433062b110\.system_generated\logs\transcript_full.jsonl'
workspace = r'C:/Users/rizky/Documents/Projek PBW Scam Gak'
project_id = '876d663244ceb41f005b1cd8fb6d1f5cc3b91025'
session_id = 'ses_0192841679305scamgak'

print(f"Reading transcript from: {transcript_path}")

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

print(f"Total raw events: {len(raw_events)}")

# Group raw events into turns:
# When USER_INPUT occurs -> user message
# Collect MODEL substantive responses and tool summary -> assistant message
messages = []
base_time = int(time.time() * 1000) - (86400 * 1000) # 24h ago

current_user_text = None
current_user_time = None
current_asst_texts = []
current_tools_used = set()

def flush_turn(user_text, asst_texts, tools_used, step_idx):
    if user_text:
        messages.append({
            "id": f"msg_{secrets.token_hex(12)}",
            "type": "user",
            "text": user_text,
            "time": {
                "created": base_time + (step_idx * 60000)
            }
        })
    if asst_texts or tools_used:
        full_text = "\n\n".join(asst_texts)
        if not full_text and tools_used:
            full_text = f"*[Menjalankan alat: {', '.join(sorted(tools_used))}]*"
        elif tools_used and len(asst_texts) > 0:
            full_text = f"*[Menjalankan: {', '.join(sorted(tools_used))}]*\n\n" + full_text

        messages.append({
            "id": f"msg_{secrets.token_hex(12)}",
            "type": "assistant",
            "agent": "build",
            "model": {
                "id": "claude-3-5-sonnet",
                "providerID": "anthropic",
                "modelID": "claude-3-5-sonnet"
            },
            "content": [
                {
                    "type": "text",
                    "text": full_text
                }
            ],
            "time": {
                "created": base_time + (step_idx * 60000) + 30000
            }
        })

step_counter = 0
for ev in raw_events:
    src = ev.get('source')
    mtype = ev.get('type')
    c = ev.get('content') or ''
    tools = ev.get('tool_calls') or []

    for t in tools:
        if isinstance(t, dict) and 'name' in t:
            current_tools_used.add(t['name'])

    if mtype == 'USER_INPUT' or src == 'USER_EXPLICIT':
        # Flush previous turn
        if current_user_text is not None or current_asst_texts:
            flush_turn(current_user_text, current_asst_texts, current_tools_used, step_counter)
            step_counter += 1
            current_asst_texts = []
            current_tools_used = set()

        m = re.search(r'<USER_REQUEST>(.*?)</USER_REQUEST>', c, re.DOTALL)
        current_user_text = m.group(1).strip() if m else c.strip()
    elif src == 'MODEL':
        # Check if substantive response
        if c and not c.startswith('Created At:') and not c.startswith('Command exited') and not c.startswith('Showing lines') and not c.startswith('Made 1 replacement') and not c.startswith('Created file') and not c.startswith('Task id'):
            current_asst_texts.append(c.strip())

# Flush final turn
if current_user_text is not None or current_asst_texts:
    flush_turn(current_user_text, current_asst_texts, current_tools_used, step_counter)

print(f"Generated {len(messages)} chronological conversation messages (both user and assistant)!")

session_data = {
    "info": {
        "id": session_id,
        "projectID": project_id,
        "title": "Scam Gak? — Pengembangan, Dark Mode & Evaluasi",
        "cost": 0,
        "tokens": {
            "input": 0,
            "output": 0,
            "reasoning": 0,
            "cache": {
                "read": 0,
                "write": 0
            }
        },
        "location": {
            "directory": workspace
        },
        "time": {
            "created": base_time,
            "updated": int(time.time() * 1000)
        }
    },
    "messages": messages
}

out_path = os.path.join(r'C:\Users\rizky\Documents\Projek PBW Scam Gak\.opencode', 'opencode-desktop-session.json')
with open(out_path, 'w', encoding='utf-8') as f:
    json.dump(session_data, f, ensure_ascii=False, indent=2)

print(f"Exported JSON file to: {out_path} ({os.path.getsize(out_path)} bytes)")

# Run import into OpenCode Desktop
cli_exe = r'C:\Users\rizky\AppData\Roaming\ai.opencode.desktop\cli\2.0.32-x64\opencode-cli.exe'
print("Re-importing full session into OpenCode Desktop via opencode-cli...")

# Delete old session
del_res = subprocess.run([cli_exe, 'session', 'delete', session_id], cwd=r'C:\Users\rizky\Documents\Projek PBW Scam Gak', capture_output=True, text=True)
print("Deleted old session:", del_res.stdout.strip())

# Import
res = subprocess.run([cli_exe, 'session', 'import', out_path], cwd=r'C:\Users\rizky\Documents\Projek PBW Scam Gak', capture_output=True, text=True)
print("Import result:", res.stdout.strip())
if res.stderr.strip():
    print("Import error:", res.stderr.strip())

# List sessions
list_res = subprocess.run([cli_exe, 'session', 'list'], cwd=r'C:\Users\rizky\Documents\Projek PBW Scam Gak', capture_output=True, text=True)
print("\n--- ACTIVE SESSIONS IN OPENCODE DESKTOP ---")
print(list_res.stdout.strip())
