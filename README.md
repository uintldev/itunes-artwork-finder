# Artwork Finder

A self-hosted web app for searching iTunes / Apple Music content and opening high-resolution artwork.

## Features

- Search albums, songs, artists, movies, apps, podcasts, audiobooks, ebooks, and TV shows
- Generate multiple artwork sizes from Apple artwork URLs
- Copy artwork links quickly
- Open artwork in a new tab
- Run locally or deploy with Docker

## Run with Docker

```bash
docker compose up -d --build
```

Open:

```text
http://localhost:8080
```

## Run with PHP built-in server

```bash
php -S localhost:8080
```

Open:

```text
http://localhost:8080
```

## Deploy on a VPS

```bash
git clone https://github.com/uintldev/artwork-finder.git
cd artwork-finder
docker compose up -d --build
```

## Notes

This project uses Apple's public iTunes Search API.

## License

MIT License.
