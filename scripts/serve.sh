#!/bin/bash
cd /var/www/homeledger

# update service worker
npm run update-sw

# run server
./yii serve -p 30202 
