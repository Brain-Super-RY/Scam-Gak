import os
import re

for root, dirs, files in os.walk('tests'):
    for file in files:
        if file.endswith('.php'):
            with open(os.path.join(root, file), 'r', encoding='utf-8') as f:
                c = f.read()
                if 'footer-emergency' in c:
                    print("Found footer-emergency in:", file)
                if 'site-footer' in c:
                    print("Found site-footer in:", file)
