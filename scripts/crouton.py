"""
Script utility untuk menjalankan Crouton Alpha (stealth/crouton-alpha via OpenRouter)
sebagai default reasoning and review model untuk projek Scam Gak?.

Penggunaan:
    python scripts/crouton.py "pertanyaan atau instruksi"
    python scripts/crouton.py -f path/to/file.php "review file ini"
"""

import sys
import os

LOCAL_BIN = os.path.join(os.path.expanduser("~"), ".local", "bin")
sys.path.append(LOCAL_BIN)
try:
    from orouter import query_model
except ImportError:
    print(f"[Error] Modul orouter tidak ditemukan di {os.path.join(LOCAL_BIN, 'orouter.py')}", file=sys.stderr)
    sys.exit(1)

def ask_crouton(prompt, system_prompt=None, files=None, stream=True):
    default_system = (
        "Kamu adalah Crouton Alpha, model AI default untuk projek Scam Gak? "
        "(Aplikasi Deteksi Penipuan Siber, Edukasi Masyarakat, dan Asisten Darurat Kejahatan Finansial Indonesia). "
        "Selalu berikan analisis mendalam, tajam, profesional, berbasis bukti teknis, dan patuh pada pedoman projek."
    )
    sys_p = system_prompt or default_system
    return query_model(
        model_name="crouton",
        prompt=prompt,
        system_prompt=sys_p,
        files=files,
        stream=stream
    )

if __name__ == "__main__":
    if len(sys.argv) < 2:
        print("Penggunaan: python scripts/crouton.py <prompt> [-f <file>]")
        sys.exit(0)
    
    files = []
    prompt_parts = []
    skip_next = False
    
    for i in range(1, len(sys.argv)):
        if skip_next:
            skip_next = False
            continue
        if sys.argv[i] == "-f" and i + 1 < len(sys.argv):
            files.append(sys.argv[i + 1])
            skip_next = True
        else:
            prompt_parts.append(sys.argv[i])
            
    full_prompt = " ".join(prompt_parts)
    ask_crouton(full_prompt, files=files if files else None)
