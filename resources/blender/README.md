# FastD 8 Blender Flow

`fastd_flow.py` builds and renders the 12-second FastD request-flow animation:

```text
REQUEST → ROUTER → MIDDLEWARE → CONTROLLER → RESPONSE
```

## Render

Blender 5.x:

```bash
mkdir -p /tmp/fastd-flow-frames
Blender -b -P resources/blender/fastd_flow.py -- \
  --frames /tmp/fastd-flow-frames
```

The frames are 1280x720 at 24 fps. Encode them with ffmpeg:

```bash
ffmpeg -framerate 24 -i /tmp/fastd-flow-frames/frame_%04d.png \
  -c:v libx264 -preset slow -crf 18 -pix_fmt yuv420p \
  -movflags +faststart resources/demo/fastd-flow.mp4
```

Poster:

```bash
cp /tmp/fastd-flow-frames/frame_0280.png \
  resources/demo/fastd-flow-poster.png
```

The scene uses procedural geometry, the official FastD mark, code cards,
execution pulses and a final FastD 8 identity plate. No external 3D assets
are required.
