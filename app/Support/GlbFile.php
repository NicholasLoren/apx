<?php

namespace App\Support;

/**
 * Checks an uploaded 3D model before it is stored: a binary glTF 2.0 file
 * (.glb) with everything inside it, that the site's viewer (three.js) can
 * open without extra decoders. Returns a reason in plain words, or null.
 */
class GlbFile
{
    private const MAGIC = 0x46546C67;      // "glTF"

    private const JSON_CHUNK = 0x4E4F534A; // "JSON"

    /** Extensions three.js handles on its own. */
    private const SUPPORTED = [
        'KHR_materials_clearcoat', 'KHR_materials_dispersion', 'KHR_materials_emissive_strength', 'KHR_materials_ior',
        'KHR_materials_iridescence', 'KHR_materials_sheen', 'KHR_materials_specular', 'KHR_materials_transmission',
        'KHR_materials_unlit', 'KHR_materials_volume', 'KHR_materials_anisotropy', 'KHR_mesh_quantization',
        'KHR_texture_transform', 'KHR_lights_punctual', 'EXT_texture_webp',
    ];

    public static function problem(string $path): ?string
    {
        $size = @filesize($path);
        $in = @fopen($path, 'rb');
        if (! $size || ! $in) {
            return __('The file could not be read.');
        }

        try {
            $head = fread($in, 20);
            if (strlen($head) < 20) {
                return __('This is not a 3D model. Upload a .glb file (binary glTF).');
            }
            ['magic' => $magic, 'version' => $version, 'length' => $length, 'chunk' => $chunk, 'type' => $type] =
                unpack('Vmagic/Vversion/Vlength/Vchunk/Vtype', $head);
            if ($magic !== self::MAGIC) {
                return __('This is not a 3D model. Upload a .glb file (binary glTF).');
            }
            if ($version !== 2) {
                return __('This model uses glTF ').$version.__('. Export it as glTF 2.0 (.glb).');
            }
            if ($length !== $size || $type !== self::JSON_CHUNK || $chunk < 2 || $chunk > $size - 20) {
                return __('The model file is damaged or incomplete. Export it again.');
            }
            // The description part of a real model is small; a huge one could take gigabytes to read.
            if ($chunk > 4 * 1024 * 1024) {
                return __('The model\'s description is unusually large. Export it again from your 3D program.');
            }
            $gltf = json_decode((string) fread($in, $chunk), true);
        } finally {
            fclose($in);
        }

        if (! is_array($gltf) || ! str_starts_with((string) ($gltf['asset']['version'] ?? ''), '2.')) {
            return __('The model file is damaged or incomplete. Export it again.');
        }
        if (empty($gltf['meshes'])) {
            return __('The file has no 3D shapes in it.');
        }
        foreach ([...($gltf['buffers'] ?? []), ...($gltf['images'] ?? [])] as $part) {
            if (isset($part['uri'])) {
                return __('The model uses separate files (textures or data). Export it as a single .glb with everything included.');
            }
        }
        $required = $gltf['extensionsRequired'] ?? [];
        if (array_intersect($required, ['KHR_draco_mesh_compression', 'EXT_meshopt_compression'])) {
            return __('Compressed models (Draco or meshopt) are not supported yet. Export it without mesh compression.');
        }
        if ($unknown = array_diff($required, self::SUPPORTED)) {
            return __('The model needs ').implode(', ', $unknown).__(', which the viewer cannot show. Export it without that option.');
        }

        return null;
    }

    /**
     * A small .glb, for tests and the styleguide: a hexagonal crystal with flat
     * faces in one material.
     *
     * @param  array<string, mixed>  $patch  merged into the glTF JSON (to build broken files in tests); [] empties a key
     */
    public static function sample(array $patch = [], array $color = [0.56, 0.38, 0.78, 1]): string
    {
        $r = 0.5;
        $ring = fn (float $y) => array_map(fn ($i) => [$r * cos($i * M_PI / 3), $y, $r * sin($i * M_PI / 3)], range(0, 5));
        [$top, $bottom] = [$ring(0.8), $ring(-0.8)];
        $tris = [];
        for ($i = 0; $i < 6; $i++) {
            $j = ($i + 1) % 6;
            // Counter-clockwise seen from outside, so the normals point out.
            array_push($tris, [$bottom[$i], $top[$i], $top[$j]], [$bottom[$i], $top[$j], $bottom[$j]],
                [$top[$j], $top[$i], [0, 1.3, 0]], [$bottom[$i], $bottom[$j], [0, -1.3, 0]]);
        }
        $pos = $nor = '';
        foreach ($tris as [$a, $b, $c]) {
            $u = [$b[0] - $a[0], $b[1] - $a[1], $b[2] - $a[2]];
            $v = [$c[0] - $a[0], $c[1] - $a[1], $c[2] - $a[2]];
            $n = [$u[1] * $v[2] - $u[2] * $v[1], $u[2] * $v[0] - $u[0] * $v[2], $u[0] * $v[1] - $u[1] * $v[0]];
            $len = sqrt($n[0] ** 2 + $n[1] ** 2 + $n[2] ** 2) ?: 1;
            foreach ([$a, $b, $c] as $p) {
                $pos .= pack('g3', ...$p);
                $nor .= pack('g3', $n[0] / $len, $n[1] / $len, $n[2] / $len);
            }
        }
        $count = count($tris) * 3;
        $bin = $pos.$nor;
        $gltf = array_replace_recursive([
            'asset' => ['version' => '2.0', 'generator' => __('APXTRACT sample')],
            'scene' => 0, 'scenes' => [['nodes' => [0]]], 'nodes' => [['mesh' => 0]],
            'meshes' => [['primitives' => [['attributes' => ['POSITION' => 0, 'NORMAL' => 1], 'material' => 0]]]],
            'materials' => [['pbrMetallicRoughness' => ['baseColorFactor' => $color, 'metallicFactor' => 0, 'roughnessFactor' => 0.2]]],
            'buffers' => [['byteLength' => strlen($bin)]],
            'bufferViews' => [['buffer' => 0, 'byteOffset' => 0, 'byteLength' => strlen($pos)], ['buffer' => 0, 'byteOffset' => strlen($pos), 'byteLength' => strlen($nor)]],
            'accessors' => [
                ['bufferView' => 0, 'componentType' => 5126, 'count' => $count, 'type' => 'VEC3', 'min' => [-$r, -1.3, -$r], 'max' => [$r, 1.3, $r]],
                ['bufferView' => 1, 'componentType' => 5126, 'count' => $count, 'type' => 'VEC3'],
            ],
        ], $patch);
        foreach ($patch as $key => $value) {
            if ($value === []) {
                $gltf[$key] = []; // array_replace_recursive keeps the old value for an empty array
            }
        }

        $json = json_encode($gltf, JSON_UNESCAPED_SLASHES);
        $json .= str_repeat(' ', (4 - strlen($json) % 4) % 4);
        $bin .= str_repeat("\0", (4 - strlen($bin) % 4) % 4);
        $body = pack('V2', strlen($json), self::JSON_CHUNK).$json.pack('V2', strlen($bin), 0x004E4942).$bin;

        return pack('V3', self::MAGIC, 2, 12 + strlen($body)).$body;
    }
}
