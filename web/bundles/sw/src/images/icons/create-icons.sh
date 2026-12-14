#!/bin/bash

ffmpeg -y -i input-icon.png -vf "scale=512:512" app-icon-512x512.png
ffmpeg -y -i input-icon.png -vf "scale=384:384" app-icon-384x384.png
ffmpeg -y -i input-icon.png -vf "scale=256:256" app-icon-256x256.png
ffmpeg -y -i input-icon.png -vf "scale=192:192" app-icon-192x192.png
ffmpeg -y -i input-icon.png -vf "scale=144:144" app-icon-144x144.png
ffmpeg -y -i input-icon.png -vf "scale=96:96" app-icon-96x96.png
ffmpeg -y -i input-icon.png -vf "scale=48:48" app-icon-48x48.png

ffmpeg -y -i input-icon.png -vf "scale=57:57" apple-icon-57x57.png
ffmpeg -y -i input-icon.png -vf "scale=60:60" apple-icon-60x60.png
ffmpeg -y -i input-icon.png -vf "scale=72:72" apple-icon-72x72.png
ffmpeg -y -i input-icon.png -vf "scale=76:76" apple-icon-76x76.png
ffmpeg -y -i input-icon.png -vf "scale=114:114" apple-icon-114x114.png
ffmpeg -y -i input-icon.png -vf "scale=120:120" apple-icon-120x120.png
ffmpeg -y -i input-icon.png -vf "scale=144:144" apple-icon-144x144.png
ffmpeg -y -i input-icon.png -vf "scale=152:152" apple-icon-152x152.png
ffmpeg -y -i input-icon.png -vf "scale=180:180" apple-icon-180x180.png


ffmpeg -y -i input-icon.png -vf "scale=32:32" favicon.ico
