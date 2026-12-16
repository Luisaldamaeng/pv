import subprocess
import json
import os

channel_url = "https://www.youtube.com/@i_a_solutions/playlists"

# Construct the yt-dlp command to get playlists and their videos in a structured format
# We want playlist title, video title, url, thumbnail, description.
# The command below dumps JSON for each video, including playlist metadata.
cmd = [
    "yt-dlp",
    "--dump-json",
    "--flat-playlist",
    channel_url
]

try:
    print("Executing yt-dlp...")
    result = subprocess.run(cmd, capture_output=True, text=True, check=True)
    print("yt-dlp finished.")
except subprocess.CalledProcessError as e:
    print("Error executing yt-dlp:", e.stderr)
    exit(1)

# yt-dlp outputs one JSON object per line per video (or playlist if using --flat-playlist on a channel, we need to be careful)
# If we run on a channel's /playlists page, yt-dlp might extract the playlists first, then we need to fetch info for each playlist.
# Wait, `--flat-playlist` on `/playlists` might just return the playlists.
# Let's test what yt-dlp outputs for the channel playlist URL.
