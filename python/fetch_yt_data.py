import json
import yt_dlp

channel_url = "https://www.youtube.com/@i_a_solutions/playlists"

ydl_opts = {
    'extract_flat': True,
    'quiet': True,
    'skip_download': True,
}

print("Fetching playlists...")
playlists = []
with yt_dlp.YoutubeDL(ydl_opts) as ydl:
    info = ydl.extract_info(channel_url, download=False)
    if 'entries' in info:
        for entry in info['entries']:
            if entry.get('_type') == 'playlist':
                playlists.append({
                    'title': entry.get('title'),
                    'url': entry.get('url'),
                    'id': entry.get('id')
                })

print(f"Found {len(playlists)} playlists.")
for p in playlists:
    print(f"  - {p['title']}")

print("\nFetching videos for each playlist...")
all_data = []

# Now for each playlist, fetch its videos but this time get descriptions and thumbnails.
ydl_opts_videos = {
    'extract_flat': 'in_playlist',
    'quiet': True,
    'skip_download': True,
}

for playlist in playlists:
    print(f"Processing playlist: {playlist['title']}")
    playlist_url = playlist['url']
    if not playlist_url:
        playlist_url = f"https://www.youtube.com/playlist?list={playlist['id']}"
        
    with yt_dlp.YoutubeDL(ydl_opts_videos) as ydl:
        try:
            p_info = ydl.extract_info(playlist_url, download=False)
            videos = []
            if 'entries' in p_info:
                for v in p_info['entries']:
                    if not v:
                        continue
                    # Flat extraction usually doesn't give full descriptions.
                    # Let's save what we get first to see if description is there.
                    videos.append({
                        'title': v.get('title'),
                        'url': v.get('url'),
                        'thumbnail': v.get('thumbnails', [{}])[-1].get('url') if v.get('thumbnails') else None,
                        'description': v.get('description'),
                        'id': v.get('id')
                    })
            all_data.append({
                'playlist_title': playlist['title'],
                'videos': videos
            })
        except Exception as e:
            print(f"Error fetching {playlist['title']}: {e}")

with open("c:/xampp/htdocs/PV/python/yt_data.json", "w", encoding="utf-8") as f:
    json.dump(all_data, f, indent=2, ensure_ascii=False)

print("Data saved to yt_data.json")
