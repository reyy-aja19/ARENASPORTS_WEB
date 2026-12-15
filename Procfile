web: php artisan migrate --force && php artisan serve --host=0.0.0.0 --port=${PORT:-8080}
worker: php artisan queue:work database --queue=default --sleep=3 --tries=3 --timeout=120 --max-time=3600
scheduler: php artisan schedule:work
