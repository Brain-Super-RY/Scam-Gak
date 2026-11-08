with open('public/assets/css/components.css', 'r', encoding='utf-8') as f:
    text = f.read()

# Let's find where "/* Exact Bento Grid & Console Styles from Figma Lux Civic */" starts
pos = text.find('/* Exact Bento Grid & Console Styles from Figma Lux Civic */')
print("Found position of appended block:", pos)
if pos != -1:
    clean = text[:pos].strip()
    with open('public/assets/css/components.css', 'w', encoding='utf-8') as f:
        f.write(clean)
    import subprocess
    res = subprocess.run(['php', 'build_css.php'], capture_output=True, text=True)
    print("Reverted build output:", res.stdout.strip())
