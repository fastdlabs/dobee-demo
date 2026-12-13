#!/usr/bin/env python3
"""Build the FastD 8 request-flow animation in Blender.

Usage:
  Blender -b -P resources/blender/fastd_flow.py -- --frames /tmp/fastd-flow-frames
  Blender -b -P resources/blender/fastd_flow.py -- --test /tmp/fastd-flow-test.png
"""

import math
import os
import random
import sys

import bpy
from mathutils import Vector

ARGS = sys.argv[sys.argv.index('--') + 1:] if '--' in sys.argv else []
ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
LOGO = os.path.join(ROOT, 'resources', 'demo', 'fastd-logo.png')
FONT_LATIN = '/System/Library/Fonts/Menlo.ttc'
FONT_LABEL = '/System/Library/Fonts/Arial Unicode.ttf'

FPS = 24
FRAME_END = 288
WIDTH = 1280
HEIGHT = 720
CYAN = (0.05, 0.78, 0.95, 1)
LIME = (0.77, 1.0, 0.18, 1)
WHITE = (0.88, 0.94, 1.0, 1)
MUTED = (0.38, 0.52, 0.68, 1)
BLUE = (0.12, 0.38, 0.95, 1)
ORANGE = (1.0, 0.45, 0.12, 1)
PINK = (1.0, 0.22, 0.5, 1)

random.seed(8)


def clear_scene():
    bpy.ops.object.select_all(action='SELECT')
    bpy.ops.object.delete(use_global=False)


def material(name, color, strength=2.5, metallic=0.0, roughness=0.3):
    mat = bpy.data.materials.new(name)
    mat.use_nodes = True
    nodes = mat.node_tree.nodes
    nodes.clear()
    out = nodes.new('ShaderNodeOutputMaterial')
    shader = nodes.new('ShaderNodeBsdfPrincipled')
    shader.inputs['Base Color'].default_value = color
    shader.inputs['Metallic'].default_value = metallic
    shader.inputs['Roughness'].default_value = roughness
    shader.inputs['Emission Color'].default_value = color
    shader.inputs['Emission Strength'].default_value = strength
    mat.node_tree.links.new(shader.outputs['BSDF'], out.inputs['Surface'])
    return mat


def add_bevel(obj, width=0.08, segments=3):
    modifier = obj.modifiers.new('bevel', 'BEVEL')
    modifier.width = width
    modifier.segments = segments


def text(name, body, size, location, color=WHITE, strength=2.2, font=FONT_LABEL, align='CENTER'):
    curve = bpy.data.curves.new(name, type='FONT')
    curve.body = body
    curve.align_x = align
    curve.align_y = 'CENTER'
    curve.size = size
    curve.extrude = 0.008
    curve.bevel_depth = 0.002
    if os.path.exists(font):
        try:
            curve.font = bpy.data.fonts.load(font)
        except Exception:
            pass
    obj = bpy.data.objects.new(name, curve)
    bpy.context.collection.objects.link(obj)
    obj.location = location
    obj.rotation_euler = (math.pi / 2, 0, 0)
    obj.data.materials.append(material(name + '-mat', color, strength))
    return obj


def cube(name, location, scale, color, strength=2.0, metallic=0.25):
    bpy.ops.mesh.primitive_cube_add(size=1, location=location)
    obj = bpy.context.object
    obj.name = name
    obj.scale = scale
    obj.data.materials.append(material(name + '-mat', color, strength, metallic, 0.25))
    add_bevel(obj)
    return obj


def cylinder(name, start, end, radius, color, strength=4.0):
    start_v = Vector(start)
    end_v = Vector(end)
    direction = end_v - start_v
    length = direction.length
    midpoint = (start_v + end_v) / 2
    bpy.ops.mesh.primitive_cylinder_add(vertices=12, radius=radius, depth=length, location=midpoint)
    obj = bpy.context.object
    obj.name = name
    obj.rotation_mode = 'QUATERNION'
    obj.rotation_quaternion = direction.to_track_quat('Z', 'Y')
    obj.data.materials.append(material(name + '-mat', color, strength, 0.2, 0.2))
    return obj


def plane(name, location, scale, color, strength=0.0, rotation=(math.pi / 2, 0, 0)):
    bpy.ops.mesh.primitive_plane_add(size=1, location=location, rotation=rotation)
    obj = bpy.context.object
    obj.name = name
    obj.scale = scale
    obj.data.materials.append(material(name + '-mat', color, strength, 0.1, 0.4))
    return obj


def key_scale(obj, frame, value):
    obj.scale = value if isinstance(value, (tuple, list)) else (value, value, value)
    obj.keyframe_insert(data_path='scale', frame=frame)


def key_loc(obj, frame, location):
    obj.location = location
    obj.keyframe_insert(data_path='location', frame=frame)


def add_stars():
    verts = []
    faces = []
    for _ in range(320):
        x = random.uniform(-28, 28)
        y = random.uniform(-45, 14)
        z = random.uniform(-12, 16)
        size = random.uniform(0.018, 0.075)
        base = len(verts)
        verts.extend([
            (x, y, z + size),
            (x + size, y, z),
            (x, y, z - size),
            (x - size, y, z),
            (x, y + size, z),
        ])
        faces.extend([
            (base, base + 1, base + 4),
            (base + 1, base + 2, base + 4),
            (base + 2, base + 3, base + 4),
            (base + 3, base, base + 4),
        ])
    mesh = bpy.data.meshes.new('star-mesh')
    mesh.from_pydata(verts, [], faces)
    mesh.update()
    stars = bpy.data.objects.new('stars', mesh)
    bpy.context.collection.objects.link(stars)
    stars.data.materials.append(material('star-material', (0.4, 0.75, 1.0, 1), 3.5, 0, 0.2))


def add_tunnel():
    for i in range(20):
        bpy.ops.mesh.primitive_torus_add(
            major_radius=11 + (i % 4) * 0.6,
            minor_radius=0.018,
            major_segments=64,
            minor_segments=4,
            location=(0, -44 + i * 6, 0),
            rotation=(math.pi / 2, 0, 0),
        )
        ring = bpy.context.object
        ring.name = 'tunnel-ring-' + str(i)
        ring.data.materials.append(material(ring.name, (0.02, 0.42, 0.55, 1), 1.1, 0.2, 0.4))


def add_logo():
    image = bpy.data.images.load(LOGO, check_existing=True)
    mat = bpy.data.materials.new('logo-material')
    mat.use_nodes = True
    mat.blend_method = 'BLEND'
    nodes = mat.node_tree.nodes
    nodes.clear()
    out = nodes.new('ShaderNodeOutputMaterial')
    tex = nodes.new('ShaderNodeTexImage')
    tex.image = image
    emission = nodes.new('ShaderNodeEmission')
    emission.inputs['Strength'].default_value = 1.8
    transparent = nodes.new('ShaderNodeBsdfTransparent')
    mix = nodes.new('ShaderNodeMixShader')
    mat.node_tree.links.new(tex.outputs['Color'], emission.inputs['Color'])
    mat.node_tree.links.new(tex.outputs['Alpha'], mix.inputs['Fac'])
    mat.node_tree.links.new(transparent.outputs['BSDF'], mix.inputs[1])
    mat.node_tree.links.new(emission.outputs['Emission'], mix.inputs[2])
    mat.node_tree.links.new(mix.outputs['Shader'], out.inputs['Surface'])

    # The official mark is black/orange; put it on a light plate so the black F
    # remains visible against the dark space background.
    bpy.ops.mesh.primitive_cube_add(size=1, location=(0, -7.45, 0.6))
    plate = bpy.context.object
    plate.name = 'logo-plate'
    plate.scale = (5.6, 0.08, 5.6)
    plate.data.materials.append(material('logo-plate-mat', (0.92, 0.96, 1.0, 1), 0.35, 0.1, 0.35))
    add_bevel(plate, 0.28, 4)

    width = 4.4
    height = width * image.size[1] / max(1, image.size[0])
    bpy.ops.mesh.primitive_plane_add(size=1, location=(0, -8.0, 0.6), rotation=(math.pi / 2, 0, 0))
    plane_obj = bpy.context.object
    plane_obj.name = 'fastd-logo'
    plane_obj.scale = (width, height, 1)
    plane_obj.data.materials.append(mat)
    return plane_obj, plate


clear_scene()
scene = bpy.context.scene
scene.render.engine = 'BLENDER_EEVEE_NEXT' if 'BLENDER_EEVEE_NEXT' in [e.identifier for e in bpy.types.RenderSettings.bl_rna.properties['engine'].enum_items] else 'BLENDER_EEVEE'
scene.render.resolution_x = WIDTH
scene.render.resolution_y = HEIGHT
scene.render.resolution_percentage = 100
scene.render.fps = FPS
scene.frame_start = 1
scene.frame_end = FRAME_END
scene.render.image_settings.file_format = 'PNG'
scene.render.film_transparent = False
world = bpy.data.worlds.new('FastDWorld')
world.use_nodes = True
world_nodes = world.node_tree.nodes
world_nodes.clear()
world_out = world_nodes.new('ShaderNodeOutputWorld')
world_bg = world_nodes.new('ShaderNodeBackground')
world_bg.inputs['Color'].default_value = (0.002, 0.006, 0.018, 1)
world_bg.inputs['Strength'].default_value = 0.18
world.node_tree.links.new(world_bg.outputs['Background'], world_out.inputs['Surface'])
scene.world = world
scene.view_settings.view_transform = 'AgX'
scene.view_settings.look = 'AgX - Medium High Contrast'
scene.view_settings.exposure = 1.0
if hasattr(scene, 'eevee') and hasattr(scene.eevee, 'taa_render_samples'):
    scene.eevee.taa_render_samples = 24

add_stars()
add_tunnel()

# Camera and target
bpy.ops.object.empty_add(type='PLAIN_AXES', location=(0, 0, 0))
target = bpy.context.object
target.name = 'camera-target'
bpy.ops.object.camera_add(location=(0, -48, 12))
camera = bpy.context.object
camera.name = 'camera'
camera.data.lens = 52
constraint = camera.constraints.new('TRACK_TO')
constraint.target = target
constraint.track_axis = 'TRACK_NEGATIVE_Z'
constraint.up_axis = 'UP_Y'
scene.camera = camera

for frame, loc, target_loc in [
    (1, (0, -48, 12), (0, 0, 0)),
    (42, (0, -31, 7), (0, 0, 0)),
    (88, (-8, -27, 5), (-1, 0, 0)),
    (142, (8, -26, 5), (1, 0, 0)),
    (160, (0, -26, 3), (0, 0, 0)),
    (210, (0, -25, 2), (0, 0, 0)),
    (238, (0, -23, -0.1), (0, -6, -0.2)),
    (288, (0, -24, -0.6), (0, -8, -0.6)),
]:
    key_loc(camera, frame, loc)
    key_loc(target, frame, target_loc)

# Title
title = text('title', 'FASTD 8.3', 1.15, (0, -2, 6.6), WHITE, 2.0)
subtitle = text('subtitle', 'REQUEST  ·  ROUTER  ·  MIDDLEWARE  ·  CONTROLLER  ·  RESPONSE', 0.30, (0, -2, 5.35), CYAN, 1.8)
for obj, start, end in [(title, 8, 36), (subtitle, 18, 46)]:
    key_scale(obj, 1, 0.001)
    key_scale(obj, start, 0.001)
    key_scale(obj, end, 1.0)
    key_scale(obj, 210, 1.0)
    key_scale(obj, 232, 0.001)

# Flow nodes
node_data = [
    ('REQUEST', -10, CYAN),
    ('ROUTER', -5, BLUE),
    ('MIDDLEWARE', 0, LIME),
    ('CONTROLLER', 5, ORANGE),
    ('RESPONSE', 10, PINK),
]
nodes = []
for index, (label, x, color) in enumerate(node_data):
    body = cube('node-' + label, (x, 0, 0), (2.15, 0.34, 1.55), color, 1.4)
    label_obj = text('label-' + label, label, 0.34, (x, -0.22, 1.15), WHITE, 2.0)
    index_obj = text('index-' + label, f'0{index + 1}', 0.18, (x, -0.22, -1.05), MUTED, 1.0)
    for obj in (body, label_obj, index_obj):
        key_scale(obj, 1, 0.001)
        key_scale(obj, 42 + index * 12, 0.001)
        key_scale(obj, 58 + index * 12, 1.0)
    nodes.append((x, body))

for index in range(len(nodes) - 1):
    start = nodes[index][0] + 1.1
    end = nodes[index + 1][0] - 1.1
    line = cylinder('edge-' + str(index), (start, 0.05, -0.1), (end, 0.05, -0.1), 0.025, CYAN, 4.0)
    key_scale(line, 1, (0.01, 0.01, 0.01))
    key_scale(line, 102 + index * 10, (0.01, 0.01, 0.01))
    key_scale(line, 120 + index * 10, (1, 1, 1))

# Code showcase card, placed between the camera and the graph for readability.
code_bg = plane('code-bg', (0, -12.0, 0.2), (8.4, 4.2, 1), (0.006, 0.012, 0.03, 1), 0.25)
code_header = text('code-header', 'ROUTES / WEB.PHP', 0.32, (-3.8, -12.1, 1.55), LIME, 2.2, FONT_LATIN, 'LEFT')
code_body = text(
    'code-body',
    "$router->get('/hello',\n"
    "    HelloController::class);\n\n"
    "return [\n"
    "    'middleware' => [CorsMiddleware::class],\n"
    "    'handler'    => Response::class,\n"
    "];",
    0.26,
    (-3.8, -12.1, 0.25),
    WHITE,
    1.8,
    FONT_LATIN,
    'LEFT',
)
code_objects = (code_bg, code_header, code_body)
code_scales = [tuple(obj.scale) for obj in code_objects]
for obj, final_scale in zip(code_objects, code_scales):
    key_scale(obj, 1, (0.001, 0.001, 1))
    key_scale(obj, 148, (0.001, 0.001, 1))
    key_scale(obj, 172, final_scale)
    key_scale(obj, 226, final_scale)
    key_scale(obj, 244, (0.001, 0.001, 1))

# Execution pulses travel along the graph
for index in range(len(nodes) - 1):
    bpy.ops.mesh.primitive_uv_sphere_add(segments=16, ring_count=8, radius=0.12, location=(nodes[index][0], -0.1, -0.1))
    pulse = bpy.context.object
    pulse.name = 'pulse-' + str(index)
    pulse.data.materials.append(material('pulse-mat-' + str(index), CYAN, 8.0))
    key_scale(pulse, 1, 0.001)
    key_scale(pulse, 160 + index * 12, 0.001)
    key_scale(pulse, 168 + index * 12, 1.0)
    key_loc(pulse, 158 + index * 12, (nodes[index][0] + 1.1, -0.1, -0.1))
    key_loc(pulse, 188 + index * 12, (nodes[index + 1][0] - 1.1, -0.1, -0.1))
    key_scale(pulse, 190 + index * 12, 0.001)

# Final FastD logo
logo, logo_plate = add_logo()
logo_final_scale = tuple(logo.scale)
logo_plate_final_scale = tuple(logo_plate.scale)
for obj, final_scale in ((logo, logo_final_scale), (logo_plate, logo_plate_final_scale)):
    key_scale(obj, 1, (0.001, 0.001, 0.001))
    key_scale(obj, 238, (0.001, 0.001, 0.001))
    key_scale(obj, 264, final_scale)
logo_word = text('logo-word', 'FastD 8', 0.72, (0, -8.1, -2.7), WHITE, 1.8)
key_scale(logo_word, 1, 0.001)
key_scale(logo_word, 246, 0.001)
key_scale(logo_word, 272, 1.0)
slogan = text('slogan', 'LIGHTWEIGHT PHP API FRAMEWORK', 0.24, (0, -8.1, -3.55), WHITE, 2.0)
key_scale(slogan, 1, 0.001)
key_scale(slogan, 252, 0.001)
key_scale(slogan, 278, 1.0)

# Light and final logo illuminate
final_light = bpy.data.lights.new('logo-light', 'AREA')
final_light.energy = 700
final_light.size = 6
final_light.color = (0.4, 0.85, 1.0)
final_light_obj = bpy.data.objects.new('logo-light', final_light)
bpy.context.collection.objects.link(final_light_obj)
final_light_obj.location = (0, -14, 5)
final_light_obj.rotation_euler = (math.pi / 2, 0, 0)

# Render settings
scene.render.filepath = '/tmp/fastd-flow-frames/frame_'
os.makedirs('/tmp/fastd-flow-frames', exist_ok=True)

if '--test' in ARGS:
    index = ARGS.index('--test')
    output = ARGS[index + 1] if index + 1 < len(ARGS) else '/tmp/fastd-flow-test.png'
    frame = 120
    if '--frame' in ARGS:
        frame = int(ARGS[ARGS.index('--frame') + 1])
    scene.frame_set(frame)
    scene.render.filepath = output
    bpy.ops.render.render(write_still=True)
else:
    if '--frames' in ARGS:
        index = ARGS.index('--frames')
        scene.render.filepath = ARGS[index + 1].rstrip('/') + '/frame_'
    bpy.ops.render.render(animation=True)
