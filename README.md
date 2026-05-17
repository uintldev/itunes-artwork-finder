# iTunes Artwork Finder

A self-hosted web app for finding high-resolution artwork from iTunes / Apple Music.

## Features

- Search by keyword
- Search by Apple Music or iTunes link
- Search by numeric Apple ID
- Open 300px, 600px, 1200px, and 3000px artwork links
- Run with Docker
- Self-hosted PHP API backend

## Run locally

    docker compose up -d --build

Then open:

    http://localhost:8080

## Deploy

Clone the repository:

    git clone https://github.com/uintldev/itunes-artwork-finder.git
    cd itunes-artwork-finder

Start the service:

    docker compose up -d --build

Default port:

    http://localhost:8080

## License

Released under the Unlicense.
