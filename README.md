# Image Storage API

Laravel 13 API for uploading and managing images. Users log in with a Sanctum token and can upload, list, view and delete only their own images. Accepted formats are PNG and JPEG, up to 5 MB.

Uploaded images are converted to WebP in a queue job (lossy for JPEG, lossless for PNG). Each image is stored once by its SHA-256 hash, so the same file uploaded again, by any user, does not take extra disk space.

## Installation

Requires PHP 8.3+ with `gd`, `exif` and `fileinfo`, and Composer.

```bash
git clone https://github.com/thelaziz/test-task.git && cd test-task
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
```

The seeder creates a test user: `test@example.com` / `password`.

Run the app and the queue worker (images are compressed by the worker):

```bash
php artisan serve
php artisan queue:work
```

PHP must allow 5 MB uploads (`upload_max_filesize = 6M`, `post_max_size = 8M`). On Windows, `php artisan serve` may fail to save uploads because it doesn't pass `TEMP` to PHP; set `upload_tmp_dir` in `php.ini` or use Laravel Herd.

Image settings are in `config/images.php` and can be changed in `.env`: `IMAGES_DISK`, `IMAGES_MAX_SIZE_KB`, `IMAGES_MAX_DIMENSION`, `IMAGES_WEBP_QUALITY`. Token lifetime is `SANCTUM_EXPIRATION` (60 minutes).

## API

Send `Accept: application/json`. Image routes need `Authorization: Bearer <token>`.

| Method | Endpoint | Response |
| --- | --- | --- |
| POST | `/api/login` | 200 with token |
| GET | `/api/images` | 200, paginated list |
| POST | `/api/images` | 201, or 200 if you already uploaded this image |
| GET | `/api/images/{id}` | 200, the WebP file (404 until processing finishes) |
| DELETE | `/api/images/{id}` | 204 |

Other users' images return 404. Wrong credentials or a bad token return 401, invalid uploads 422, and more than 5 login attempts per minute 429.

```bash
curl -X POST http://localhost:8000/api/login -d "email=test@example.com&password=password"
curl -X POST http://localhost:8000/api/images -H "Authorization: Bearer $TOKEN" -F "image=@photo.jpg"
curl http://localhost:8000/api/images -H "Authorization: Bearer $TOKEN"
curl http://localhost:8000/api/images/1 -H "Authorization: Bearer $TOKEN" -o photo.webp
curl -X DELETE http://localhost:8000/api/images/1 -H "Authorization: Bearer $TOKEN"
```

## How it works

There are two tables. `image_files` holds one row per stored file (hash, path, size, dimensions). `images` holds one row per user upload and points to a file. While the job hasn't run yet, `image_file_id` is null.

On upload, the file is hashed. If the hash is already stored, the upload is linked to the existing file right away. Otherwise the original is saved temporarily and `ProcessUploadedImage` converts it to WebP, saves it and deletes the temporary file. When an image is deleted, its file is removed only if no other upload uses it.

Concurrent uploads and deletes run in transactions with row locks, and the unique hash index prevents two copies of the same file.

For higher load (100k+ uploads a day), add queue workers and set `IMAGES_DISK=s3` (needs `league/flysystem-aws-s3-v3`) so files are shared between servers.

Notes:

- Images larger than 4096 px on a side are rejected to limit memory use.
- Only identical files are deduplicated; the same picture saved with different settings is stored separately.
- A corrupted file that passes validation is removed by the job, so it disappears from the list.
