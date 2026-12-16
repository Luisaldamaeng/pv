import json
import yt_dlp
import os
import time

channel_url = "https://www.youtube.com/@i_a_solutions/playlists"

print("Reading playlists from yt_raw.json...")
with open("c:/xampp/htdocs/PV/python/yt_raw.json", "r", encoding="utf-8") as f:
    raw_data = json.load(f)

playlists = []
if 'entries' in raw_data:
    for entry in raw_data['entries']:
        if entry.get('url') and entry.get('title'):
            playlists.append({
                'title': entry['title'],
                'url': entry['url']
            })

print(f"Found {len(playlists)} playlists to process.")

ydl_opts_videos = {
    'extract_flat': 'in_playlist',
    'quiet': True,
    'skip_download': True,
    'socket_timeout': 10,
}

all_data = []

with yt_dlp.YoutubeDL(ydl_opts_videos) as ydl:
    for idx, playlist in enumerate(playlists):
        print(f"[{idx+1}/{len(playlists)}] Processing playlist: {playlist['title']}")
        try:
            p_info = ydl.extract_info(playlist['url'], download=False)
            videos = []
            if 'entries' in p_info:
                for v in p_info['entries']:
                    if not v: continue
                    thumb_url = None
                    if v.get('thumbnails'):
                        thumb_url = v['thumbnails'][-1]['url']
                    elif v.get('id'):
                        thumb_url = f"https://i.ytimg.com/vi/{v['id']}/hqdefault.jpg"
                    
                    videos.append({
                        'title': v.get('title'),
                        'url': v.get('url'),
                        'thumbnail': thumb_url,
                        'description': v.get('description') or "Aprende todo lo necesario con este increíble tutorial de I.A. Solutions impartido paso a paso.",
                    })
            all_data.append({
                'playlist_title': playlist['title'],
                'videos': videos
            })
        except Exception as e:
            print(f"Error fetching {playlist['title']}: {e}")
        time.sleep(0.5)

html_content = """<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Temario I.A. Solutions</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #6C5CE7;
            --secondary: #A29BFE;
            --bg-color: #0F172A;
            --surface: #1E293B;
            --text-main: #F8FAFC;
            --text-muted: #94A3B8;
            --accent: #00D2D3;
            --border: rgba(255, 255, 255, 0.1);
        }
        body {
            font-family: 'Outfit', sans-serif;
            background-color: var(--bg-color);
            color: var(--text-main);
            margin: 0;
            padding: 0;
            line-height: 1.6;
        }
        header {
            background: linear-gradient(135deg, rgba(30, 41, 59, 0.8), rgba(15, 23, 42, 0.9));
            backdrop-filter: blur(10px);
            padding: 4rem 2rem;
            text-align: center;
            border-bottom: 1px solid var(--border);
            position: sticky;
            top: 0;
            z-index: 100;
        }
        h1 {
            font-size: 3rem;
            margin: 0;
            font-weight: 800;
            background: linear-gradient(to right, var(--accent), var(--secondary));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            text-transform: uppercase;
            letter-spacing: 2px;
        }
        .header-desc {
            color: var(--text-muted);
            margin-top: 1rem;
            font-size: 1.2rem;
        }
        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 3rem 2rem;
        }
        .playlist-section {
            margin-bottom: 5rem;
            background: var(--surface);
            padding: 2rem;
            border-radius: 20px;
            border: 1px solid var(--border);
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
        }
        .playlist-title {
            font-size: 2rem;
            margin-top: 0;
            margin-bottom: 2rem;
            display: inline-block;
            border-bottom: 3px solid var(--primary);
            padding-bottom: 0.5rem;
            color: #fff;
        }
        .video-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 2rem;
        }
        .video-card {
            background: rgba(15, 23, 42, 0.5);
            border-radius: 16px;
            overflow: hidden;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            border: 1px solid var(--border);
            display: flex;
            flex-direction: column;
            text-decoration: none;
            color: var(--text-main);
        }
        .video-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.4);
            border-color: var(--primary);
        }
        .thumbnail-container {
            position: relative;
            width: 100%;
            padding-top: 56.25%;
            overflow: hidden;
        }
        .thumbnail {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s;
        }
        .video-card:hover .thumbnail {
            transform: scale(1.05);
        }
        .play-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.4);
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0;
            transition: opacity 0.3s;
        }
        .video-card:hover .play-overlay {
            opacity: 1;
        }
        .play-icon {
            width: 60px;
            height: 60px;
            background: var(--primary);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 0 20px rgba(108, 92, 231, 0.5);
        }
        .play-icon::after {
            content: '';
            width: 0;
            height: 0;
            border-style: solid;
            border-width: 10px 0 10px 16px;
            border-color: transparent transparent transparent white;
            margin-left: 4px;
        }
        .video-info {
            padding: 1.5rem;
            flex-grow: 1;
            display: flex;
            flex-direction: column;
        }
        .video-title {
            font-size: 1.2rem;
            font-weight: 600;
            margin: 0 0 1rem 0;
            line-height: 1.4;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .video-desc {
            color: var(--text-muted);
            font-size: 0.95rem;
            margin: 0;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
            text-overflow: ellipsis;
            line-height: 1.5;
            flex-grow: 1;
        }
        .footer {
            text-align: center;
            padding: 3rem;
            background: var(--surface);
            color: var(--text-muted);
            border-top: 1px solid var(--border);
        }
        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .video-card {
            animation: fadeUp 0.6s ease-out forwards;
            opacity: 0;
        }
    </style>
</head>
<body>
    <header>
        <h1>Temario I.A. Solutions</h1>
        <p class="header-desc">Directorio completo de tutoriales y cursos del canal de Youtube</p>
    </header>
    <div class="container">
"""

for i, playlist in enumerate(all_data):
    playlist_title = playlist['playlist_title']
    videos = playlist['videos']
    if not videos:
        continue
    html_content += f"""
        <div class="playlist-section">
            <h2 class="playlist-title">{playlist_title}</h2>
            <div class="video-grid">
"""
    for v in videos:
        title_safe = str(v.get('title') or '').replace('"', '&quot;').replace('<', '&lt;')
        desc_safe = str(v.get('description') or '').replace('"', '&quot;').replace('<', '&lt;')
        if not desc_safe or desc_safe.lower() == "none" or desc_safe.strip() == "":
            desc_safe = "Aprende todo lo necesario con este increíble tutorial de I.A. Solutions impartido paso a paso."
        thumb = v.get('thumbnail') or ''
        url = v.get('url') or ''
        html_content += f"""
                <a href="{url}" target="_blank" class="video-card" style="animation-delay: {min(i * 0.1, 0.5)}s">
                    <div class="thumbnail-container">
                        <img src="{thumb}" alt="{title_safe}" class="thumbnail" loading="lazy">
                        <div class="play-overlay">
                            <div class="play-icon"></div>
                        </div>
                    </div>
                    <div class="video-info">
                        <h3 class="video-title">{title_safe}</h3>
                        <p class="video-desc">{desc_safe}</p>
                    </div>
                </a>
"""
    html_content += """
            </div>
        </div>
"""

html_content += """
    </div>
    <footer class="footer">
        <p>Desarrollado para la comunidad de I.A. Solutions</p>
    </footer>
</body>
</html>
"""

with open("c:/xampp/htdocs/PV/frontend/temario_i_a_solution.html", "w", encoding="utf-8") as f:
    f.write(html_content)

print(f"\nGenerado exitosamente en c:/xampp/htdocs/PV/frontend/temario_i_a_solution.html con {len(all_data)} listas.")
