# Miku's Holiday Journal

A responsive Hatsune Miku-inspired holiday journal built with PHP, Bootstrap 5, and a local JSON file.

## Run locally

- **PHP's built-in server:** From this folder, run `php -S localhost:8000`, then open <http://localhost:8000>.
- **XAMPP:** Copy this folder into `xampp/htdocs/`, start Apache, then open `http://localhost/miku-holiday-journal/`.

PHP needs write access to this folder to save new entries to `journal.json` and uploaded photos to `uploads/`. Photos are optional; JPG, PNG, GIF, and WebP files up to 5 MB are supported. Four clearly marked sample memories are included; replace them with your own real holiday memories for the assignment.

The app validates submitted entries on the server, keeps form values when validation fails, redirects after successful saves, filters entries with `$_GET`, and escapes displayed values with `htmlspecialchars`.
