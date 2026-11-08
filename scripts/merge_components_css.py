import re
import subprocess

with open('public/assets/css/components.css', 'r', encoding='utf-8') as f:
    text = f.read()

# Separate keyframes and media queries
keyframes = re.findall(r'@keyframes[^{]+\{(?:[^{}]+|\{[^{}]*\})*\}', text)
for kf in keyframes:
    text = text.replace(kf, '')

media_queries = re.findall(r'@media[^{]+\{(?:[^{}]+|\{[^{}]*\})*\}', text)
for mq in media_queries:
    text = text.replace(mq, '')

# Parse regular rules
rules = re.findall(r'([^{}]+)\{([^{}]+)\}', text)

merged = {}
order = []

for sel, body in rules:
    s = sel.strip()
    # parse properties
    props = [p.strip() for p in body.split(';') if p.strip()]
    if s not in merged:
        merged[s] = {}
        order.append(s)
    for p in props:
        if ':' in p:
            k, v = p.split(':', 1)
            merged[s][k.strip()] = v.strip()

out_rules = []
for s in order:
    prop_strs = [f"{k}: {v};" for k, v in merged[s].items()]
    out_rules.append(f"{s} {{ {' '.join(prop_strs)} }}")

new_css = '\n'.join(out_rules) + '\n\n' + '\n\n'.join(keyframes) + '\n\n' + '\n\n'.join(media_queries)

with open('public/assets/css/components.css', 'w', encoding='utf-8') as f:
    f.write(new_css)

res = subprocess.run(['php', 'build_css.php'], capture_output=True, text=True)
print("After deduplication build output:", res.stdout.strip())
