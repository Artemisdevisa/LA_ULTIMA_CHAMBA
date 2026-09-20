# Comandos Laravel - Base de Datos

## Migraciones
php artisan make:migration create_tabla_table   # Crear migración
php artisan migrate                              # Ejecutar migraciones
php artisan migrate:fresh                        # Borrar todo y migrar
php artisan migrate:rollback                     # Revertir última migración
php artisan migrate:status                       # Ver estado de migraciones

## Modelos
php artisan make:model NombreModelo              # Crear modelo
php artisan make:model NombreModelo -m           # Crear modelo + migración

## Seeders
php artisan make:seeder NombreSeeder             # Crear seeder
php artisan db:seed                              # Ejecutar seeders
php artisan migrate:fresh --seed                 # Fresh + seeders