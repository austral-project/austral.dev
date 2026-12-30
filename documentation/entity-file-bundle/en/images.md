# Show images and files

[Contents](README.md)

## The two Twig functions

```twig
{{ image(photo, 'image') }}
{{ download(photo, 'image') }}
```

| Function | Result |
|----------|----------|
| `image(object, field, type, mode, width, height, options)` | Address of an image, reduced or not |
| `download(object, field, options)` | Address that downloads the original file |

Both return `null` if the field is empty or if the file no longer exists.

They also exist as filters: `photo|austral_entity_file_image_url('image')` and `photo|austral_entity_file_download_url('image')`.

## Choose the size

```twig
{{ image(photo, 'image', 'original', 'resize', 400) }}
```

`'original'` means the whole image. Put the name of a [crop](recadrage.md) instead to use it.

- With a single dimension, the other one is calculated. To give only the height: `image(photo, 'image', 'original', 'resize', null, 300)`.
- Without dimensions, the original image is returned.
- The width and the height go from 1 to 4000 pixels. Beyond that, the response is a 404 error.

When you give **both** dimensions, the mode decides about the result. Here is what becomes of a 1600 × 1000 image requested in 400 × 400:

| Mode | Result | Effect |
|------|----------|-------|
| `resize` | 640 × 400 | Covers the whole area, without distortion |
| `resize-max` | 400 × 250 | Fits in the area, without distortion |
| `resize-force` | 400 × 400 | **Distorts** the image |
| `i` | 400 × 250 | Fits in the area, without ever enlarging |
| `o` | 400 × 400 | Fills the area and cuts what goes beyond, without ever enlarging |

`resize-min` also exists and gives the same result as `resize` here. The `resize` modes enlarge a small image; `i` and `o` do not.

For a square, use `o`. The CSS keeps the layout if the image is smaller than the area:

```twig
<img src="{{ image(photo, 'image', 'original', 'o', 400, 400) }}"
     style="width: 400px; height: 400px; object-fit: cover" alt="{{ photo.imageAlt }}">
```

## What is not resized

| Format | Behavior |
|--------|--------------|
| SVG | Returned as it is: it adapts to every size |
| Animated WebP | Kept as it is, so as not to lose the animation: neither reduced, nor cropped, nor compressed. Watch its weight |

## WebP and compression

The `webp` option asks for the WebP version of a JPEG or PNG image:

```twig
<picture>
  <source srcset="{{ image(photo, 'image', 'original', 'resize', 800, null, {webp: true}) }}" type="image/webp">
  <img src="{{ image(photo, 'image', 'original', 'resize', 800) }}" alt="{{ photo.imageAlt }}">
</picture>
```

> The WebP version is made by a compression tool. **Without it, the address ends with `.webp` but the content remains JPEG or PNG.** Only use this option once the compression is in place.

Two ways to put it in place:

```yaml
austral_entity_file:
    compression:
        command: 'squoosh-cli'              # a program installed on the server
        # command: 'api://squoosh:3000'     # or an HTTP service
        options:
            mozjpeg:    { quality: 70 }     # JPEG
            oxipng:     { level: 1 }        # PNG
            webp:       { quality: 70 }
```

| Form | Call |
|-------|-------|
| Program | Run in the background: the WebP version arrives a little after the first visit |
| `api://host:port` | POST request to `http://host:port/optimize`, waited for up to 30 seconds |

The HTTP service receives **file paths**, not the files. It must therefore see the same folders as PHP, with the same paths. If it does not answer, sending the image fails.

To compress the images already present:

```bash
php bin/console austral:file:compress
```

The command goes through all the folders of files and thumbnails. Without `compression.command`, it changes nothing.

## Information about a file

```twig
{% if photo|austral_entity_file_exist('image') %}
  {{ photo|austral_entity_file_mime_type('image') }}, {{ photo|austral_entity_file_size('image', true) }}
{% endif %}
```

| Filter | Result for a 1600 × 1000 image |
|--------|----------------------------------------|
| `austral_entity_file_exist('image')` | `true` |
| `austral_entity_file_size('image')` | `28492` (bytes) |
| `austral_entity_file_size('image', true)` | `28 Ko` |
| `austral_entity_file_mime_type('image')` | `image/jpeg` |
| `austral_entity_file_is_image('image')` | `true` |
| `austral_entity_file_image_size('image')` | `{width: 1600, height: 1000}` |
| `austral_entity_file_image_size('image', false)` | `1600 x 1000` |
| `austral_entity_file_image_ratio('image')` | `1.6` |
| `austral_entity_file_path('image')` | Path on the disk, `null` for a [private file](fichiers-prives.md) |
| `austral_entity_file_parameters('image')` | All of the above, in one array |

`austral_entity_file_image_ratio('image', 'desktop')` gives the proportions of a crop.

Each filter also exists as a function, with the same name: `austral_entity_file_exist(photo, 'image')`.

## Options of the links

The last argument of `image()` and `download()` is an array:

| Key | Role |
|-----|------|
| `urlType` | Type of address. `0` gives a complete address, with the domain: useful in an email |
| `urlPath` | Name of another route |
| `webp` | WebP version, for `image()`. Its mere presence enables it, even at `false` |

```twig
{{ download(photo, 'image', {urlType: 0}) }}
```

## Cache

A public thumbnail is kept for one year by the browser. For visitors to see a change right away, `image()` ends the address with a code:

```
/thumbnail/photo/…/equipe.jpg?v=2f15a9ba&sig=…
```

The code `v` changes when the file is replaced or cropped. You have nothing to do, even if the new file has the same name.

> Always use `image()`. An address copied by hand in a text keeps the old code, and can therefore show the old image.

The address of a public thumbnail matches its place in `public/`. Once created, it is served directly by the web server, without going through PHP.

To make a thumbnail again, add `&force` to a signed address that goes through PHP. This parameter only works in debug mode, or for a user who has the `private.access_role` role. You can also empty `public/thumbnail`: everything is created again on demand.

## Signed addresses

`image()` adds a signature, `sig`. Without it, a new thumbnail is not created: a visitor therefore cannot fill your disk by asking for every size.

| Address | Thumbnail already created | New thumbnail |
|---------|----------------------|--------------------|
| Signed | Sent | Created, then sent |
| Without a signature, or changed | Sent | 404 |

You have nothing to do if you use `image()`. An address written by hand, in a template, a script or an email, no longer creates a thumbnail: replace it with `image()`.

To change the size of an address in PHP, sign it again:

```php
use Austral\EntityFileBundle\File\Link\ThumbnailSigner;

public function __construct(private readonly ThumbnailSigner $thumbnailSigner)
{
}

$url = $this->thumbnailSigner->sign(str_replace('/300x/', '/600x/', $url));
```

- In JavaScript, you cannot sign: prepare the addresses in the template.
- The signature uses `APP_SECRET`. If it is empty, `image()` throws an exception. If it changes, the cached pages must be made again.
- After the update that brings the signatures, clear the cache of the application, the one of the blocks (`austral:cache:rebuild --render`) and the HTTP cache. Their pages still contain addresses without a signature.
