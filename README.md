# 0376-RA6PR1-MonteroSolisStephenDaniel

## Projecte Web: PHP + MySQL - Sistema de Tracking d'Hores

### Descripció
Aplicació web per al control d'hores de feina, gestió de projectes i reportatge per a empreses.

### Funcionalitats Principals
- **Control d'hores**: Fitxatge d'entrada/sortida i registre de temps per projecte
- **Gestió de projectes**: Creació, assignació i seguiment d'hores per projecte
- **Reports**: Informes d'hores per empleat, projecte i departament
- **Alertes**: Detecció automàtica d'incompliments d'hores
- **Multirol**: Admin, Manager, Employee

### Estructura del Projecte
```
├── config/
│   └── database.php      # Configuració de la base de dades
├── includes/
│   ├── auth.php          # Funcions d'autenticació
│   ├── functions.php     # Funcions generals
│   └── security.php      # Validacions i seguretat
├── public/
│   ├── index.php         # Pàgina principal
│   ├── login.php         # Inici de sessió
│   ├── register.php      # Registre d'usuaris
│   ├── dashboard.php     # Tauler principal
│   ├── fichaje.php       # Fitxatge d'hores
│   ├── proyectos.php     # Gestió de projectes
│   ├── reports.php       # Informes i reports
│   └── admin.php         # Panell d'administració
├── assets/
│   ├── css/
│   │   └── style.css     # Estils principals
│   └── js/
│       └── main.js       # JavaScript principal
├── database/
│   └── schema.sql        # Esquema de la base de dades
├── .htaccess             # Configuració Apache
└── logout.php            # Tancar sessió
```

### Base de Dades
- **users**: Usuaris del sistema (empleats, managers, admin)
- **projects**: Projectes de l'empresa
- **time_entries**: Registres de temps (fitxatges)
- **departments**: Departaments de l'empresa
- **alerts**: Alertes d'incompliment

### Tecnologies
- **PHP 8.x** amb PDO per a accés a MySQL
- **MySQL/MariaDB** per a la base de dades
- **HTML5, CSS3, JavaScript** per al frontend
- **Git** per al control de versions

### Instal·lació
1. Clonar el repositori
2. Configurar `config/database.php` amb les credencials
3. Importar `database/schema.sql` a MySQL
4. Pujar el contingut a un servidor web amb PHP i MySQL

### Seguretat
- Passwords xifrats amb `password_hash()`
- Prepared Statements per evitar SQL Injection
- Validació i neteja d'entrades
- Sessions segures amb regeneració d'ID

### Autor
Stephen Daniel Montero Solis