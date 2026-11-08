import subprocess

# Let's inspect current components.css
with open('public/assets/css/components.css', 'r', encoding='utf-8') as f:
    comp = f.read()

print("Current components.css length:", len(comp))

# Let's run build_css.php right now to check baseline
res = subprocess.run(['php', 'build_css.php'], capture_output=True, text=True)
print("Current build output:", res.stdout.strip())
