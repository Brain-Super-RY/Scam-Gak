import re
import subprocess

with open('public/assets/css/components.css', 'r', encoding='utf-8') as f:
    text = f.read()

# Let's find all duplicate selectors
rules = re.findall(r'([^{}]+)\{([^{}]+)\}', text)
print("Total rules in components.css:", len(rules))

sel_map = {}
for sel, body in rules:
    s = sel.strip()
    sel_map[s] = sel_map.get(s, 0) + 1

dups = {k: v for k, v in sel_map.items() if v > 1}
print("Duplicate selectors count:", len(dups))
for k, v in list(dups.items())[:15]:
    print(f"  {v}x: {k}")
