import re
import subprocess

# Let's restore components.css and see what was already there
res = subprocess.run(['git', 'checkout', 'public/assets/css/components.css'], capture_output=True, text=True)
# If git is not installed, we can write back the clean components.css from earlier backup or analyze duplicates
