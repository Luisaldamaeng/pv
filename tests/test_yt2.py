import json
import yt_dlp

channel_url = "https://www.youtube.com/@i_a_solutions/playlists"

ydl_opts = {
    'extract_flat': True,
    'quiet': True,
}

print("Fetching channel info...")
with yt_dlp.YoutubeDL(ydl_opts) as ydl:
    info = ydl.extract_info(channel_url, download=False)
    with open("c:/xampp/htdocs/PV/python/yt_raw.json", "w", encoding="utf-8") as f:
        json.dump(info, f, indent=2, ensure_ascii=False)

print("Saved raw yt_dlp output to yt_raw.json")
