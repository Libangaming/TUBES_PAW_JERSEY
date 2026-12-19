nih langkah yg harus di lakukan

1. git clone https://github.com/Libangaming/TUBES_PAW_JERSEY.git
    
2. cd TUBES_PAW_JERSEY\TubesPAW
   
3. composer install
   
4. benerin env nya di sesuaikan 
    DB_CONNECTION=mysql
    DB_HOST=127.0.0.1
    DB_PORT=3306
    DB_DATABASE=custom_design
    DB_USERNAME=root
    DB_PASSWORD=
   
6. php artisan key:generate

7. php artisan migrate --seed

8. php artisan storage:link

9. npm install

10. npm run build

11. php artisan serve


