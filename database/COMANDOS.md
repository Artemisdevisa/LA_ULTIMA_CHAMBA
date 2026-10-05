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
php artisan make:model NombreModelo -mc          # Crear modelo + migración + controlador

## Controladores
php artisan make:controller NombreController                                  # Crear controlador vacío
php artisan make:controller NombreController --resource                       # Crear controlador con index, create, store, show, edit, update, destroy
php artisan make:controller NombreController --resource --model=NombreModelo  # Igual que el anterior, pero recibe el modelo en los métodos
php artisan route:list --path=panel/vehiculos                                 # Ver rutas registradas de una sección

## Seeders
php artisan make:seeder NombreSeeder             # Crear seeder
php artisan db:seed                              # Ejecutar seeders
# borra todas las tablas y las crea desde el inicio
php artisan migrate:fresh --seed                 # Fresh + seeders