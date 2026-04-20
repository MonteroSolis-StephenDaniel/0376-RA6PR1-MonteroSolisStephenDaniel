# 0376-RA6PR1-MonteroSolisStephenDaniel
## Documentació del Projecte Web: PHP + MySQL

### Tasca 2: Gestió de Formularis i Seguretat d'Entrada

#### 2.1 Recollida de dades amb $_GET o $_POST

**Fitxer:** `public/login.php`
**Ubicació:** Línies 25-28
**Snippet:**
```php
// Recollir dades del formulari amb POST
$email = isset($_POST['email']) ? $_POST['email'] : '';
$password = isset($_POST['password']) ? $_POST['password'] : '';
```

**Explicació:** S'utilitza $_POST per recollir les dades del formulari de login. Es tria $_POST en lloc de $_GET perquè les credencials d'usuari són sensibles i no haurien de mostrar-se a la URL. A més, $_POST permet enviar més dades i és més segur per a informació sensible.

**Fitxer:** `public/register.php`
**Ubicació:** Línies 25-29
**Snippet:**
```php
// Recollir dades del formulari amb POST
$firstName = isset($_POST['first_name']) ? $_POST['first_name'] : '';
$lastName = isset($_POST['last_name']) ? $_POST['last_name'] : '';
$email = isset($_POST['email']) ? $_POST['email'] : '';
$password = isset($_POST['password']) ? $_POST['password'] : '';
$confirmPassword = isset($_POST['confirm_password']) ? $_POST['confirm_password'] : '';
```

**Explicació:** També s'utilitza $_POST per al registre d'usuaris per les mateixes raons de seguretat. Les dades personals i contrasenyes no haurien de quedar enregistrades a les URLs ni en els logs del servidor.

#### 2.2 Neteges de dades amb htmlspecialchars() i filter_var()

**Fitxer:** `includes/auth.php`
**Ubicació:** Línies 28-31
**Snippet:**
```php
// Validar dades d'entrada
$email = filter_var(trim($email), FILTER_SANITIZE_EMAIL);
$firstName = htmlspecialchars(trim($firstName), ENT_QUOTES, 'UTF-8');
$lastName = htmlspecialchars(trim($lastName), ENT_QUOTES, 'UTF-8');
```

**Explicació:** 
- **filter_var()** amb FILTER_SANITIZE_EMAIL: Neteges específic per a emails que elimina caràcters invàlids i valida el format bàsic.
- **htmlspecialchars()** amb ENT_QUOTES: Converteix caràcters especials HTML (<, >, &, ", ') en entitats HTML per prevenir XSS (Cross-Site Scripting). El paràmetre ENT_QUOTES assegura que tant cometes simples com dobles siguin convertides.

**Diferència entre les funcions:**
- **filter_var()**: Especialitzada en validació i neteges de tipus de dades específiques (emails, URLs, etc.)
- **htmlspecialchars()**: Converteix caràcters HTML perillosos en entitats segures per prevenir injeccions HTML/JavaScript

**Fitxer:** `includes/functions.php`
**Ubicació:** Línies 20-24
**Snippet:**
```php
// Netejar dades d'entrada
function cleanInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}
```

**Explicació:** Aquesta funció utilitza un procés de neteges en 3 passos:
1. **trim()**: Elimina espais en blanc al principi i final
2. **stripslashes()**: Elimina barres invertides (protecció contra magic quotes)
3. **htmlspecialchars()**: Converteix caràcters HTML perillosos

### Tasca 3: Persistència de Dades

#### 3.1 Funció session_start()

**Fitxer:** `includes/auth.php`
**Ubicació:** Línies 18-20
**Snippet:**
```php
function startSecureSession() {
    if (session_status() === PHP_SESSION_NONE) {
        // Configuració de seguretat per a la sessió
        ini_set('session.cookie_httponly', 1); // Prevenir accés JavaScript a cookies
        ini_set('session.use_strict_mode', 1); // Prevenir fixació de sessió
        session_start();
    }
}
```

**Explicació:** La funció `session_start()` s'ha de cridar al principi del fitxer perquè:
1. **Inicialitza el sistema de sessions**: Crea o recupera la sessió de l'usuari
2. **Accés a $_SESSION**: Només després de session_start() es pot accedir a la superglobal $_SESSION
3. **Gestió de cookies**: Configura les cookies de sessió abans que es creïn
4. **Seguretat**: Les configuracions de seguretat (httponly, strict_mode) s'han d'establir abans d'iniciar la sessió

#### 3.2 Ús de $_SESSION i setcookie()

**Fitxer:** `includes/auth.php`
**Ubicació:** Línies 108-113
**Snippet:**
```php
// Guardar dades a la sessió
$_SESSION['user_id'] = $user['id'];
$_SESSION['user_email'] = $user['email'];
$_SESSION['user_name'] = $user['first_name'] . ' ' . $user['last_name'];
$_SESSION['user_role'] = $user['role'];
$_SESSION['user_department'] = $user['department_id'];
$_SESSION['login_time'] = time();
```

**Explicació:** S'utilitza $_SESSION per guardar informació temporal de l'usuari durant la sessió:
- **Informació sensible**: ID d'usuari, rol, departament
- **Informació de sessió**: Nom complet, hora d'inici
- **Durada**: Les dades es mantenen mentre duri la sessió

**Fitxer:** `includes/auth.php`
**Ubicació:** Línies 124-127
**Snippet:**
```php
// Eliminar la cookie de sessió si existeix
if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time() - 3600, '/');
}
```

**Explicació:** S'utilitza setcookie() per eliminar la cookie de sessió durant el logout:
- **Nom de la cookie**: session_name() obté el nom de la cookie de sessió
- **Valor buit**: '' per eliminar el valor
- **Temps negatiu**: time() - 3600 perquè la cookie expiri
- **Ruta**: '/' perquè cobreixi tot el domini

**Per què no és segur guardar la contrasenya en una Cookie:**
1. **Visibilitat**: Les cookies es poden llegir fàcilment des del navegador
2. **Persistència**: Les cookies poden durar molt de temps, augmentant el risc
3. **Accés client**: Qualsevol script JavaScript pot accedir a les cookies (excepte les HttpOnly)
4. **Transmissió**: Les cookies s'envien en cada petició HTTP
5. **Almacenament**: Les cookies es desen al disc dur de l'usuari
6. **Xifrat**: Les cookies no estan xifrades per defecte

### Tasca 4: Autenticació i Xifrat

#### 4.1 Creació d'usuaris amb password_hash()

**Fitxer:** `includes/auth.php`
**Ubicació:** Línies 40-41
**Snippet:**
```php
// Xifrar la contrasenya amb password_hash
// L'algorisme per defecte és PASSWORD_DEFAULT (actualment bcrypt)
$hashedPassword = password_hash($password, PASSWORD_DEFAULT);
```

**Explicació:** S'utilitza password_hash() per xifrar les contrasenyes abans de desar-les a la base de dades:
- **PASSWORD_DEFAULT**: Utilitza l'algorisme per defecte de PHP (actualment bcrypt)
- **Salt automàtic**: PHP genera un salt aleatori automàticament
- **Adaptatiu**: L'algorisme pot millorar-se en futures versions de PHP
- **Segur**: bcrypt és un algorisme de xifrat lent que protegeix contra atacs de força bruta

#### 4.2 Validació d'accés amb password_verify()

**Fitxer:** `includes/auth.php`
**Ubicació:** Línies 82-85
**Snippet:**
```php
// Verificar contrasenya amb password_verify
// Aquesta funció compara la contrasenya plana amb el hash emmagatzemat
// sense necessitat de conèixer la contrasenya real
if (!password_verify($password, $user['password'])) {
    return ['success' => false, 'message' => 'Email o contrasenya incorrectes'];
}
```

**Explicació:** password_verify() permet validar l'accés sense conèixer la contrasenya real perquè:
1. **Comparació segura**: Compara la contrasenya plana amb el hash emmagatzemat
2. **Salt inclòs**: El salt està inclòs al hash, així que no cal gestionar-lo per separat
3. **Algorisme transparent**: No cal saber quin algorisme es va utilitzar per xifrar
4. **Resistent a timing attacks**: La funció té un temps d'execució constant

#### 4.3 Funcions de logout: session_unset() i session_destroy()

**Fitxer:** `includes/auth.php`
**Ubicació:** Línies 120-122
**Snippet:**
```php
// Eliminar totes les variables de sessió
$_SESSION = array();
```

**Explicació:** session_unset() (o $_SESSION = array()) elimina totes les variables de sessió però no destrueix la sessió en si. Aquest pas assegura que no quedin dades sensibles a la sessió.

**Fitxer:** `includes/auth.php`
**Ubicació:** Línies 129-130
**Snippet:**
```php
// Destruir la sessió
session_destroy();
```

**Explicació:** session_destroy() elimina completament la sessió del servidor:
1. **Elimina arxiu de sessió**: Esborra el fitxer de sessió del servidor
2. **Allibera memòria**: Allibera els recursos del servidor
3. **Finalitza sessió**: La sessió ja no existeix
4. **Força reautenticació**: L'usuari haurà de tornar a iniciar sessió

### Tasca 5: Connexió i Seguretat de Base de Dades

#### 5.1 Fitxer de configuració de base de dades

**Fitxer:** `config/database.php`
**Ubicació:** Línies 25-38
**Snippet:**
```php
try {
    // DSN (Data Source Name) - Identificador de la font de dades
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
    
    // Opcions de PDO per a seguretat i rendiment
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // Llençar excepcions en cas d'error
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // Retornar arrays associatius
        PDO::ATTR_EMULATE_PREPARES   => false,                  // Utilitzar prepared statements natius
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci"
    ];
    
    // Crear la connexió PDO
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
```

**Explicació del DSN:**
- **mysql**: Tipus de base de dades
- **host**: Adreça del servidor MySQL
- **dbname**: Nom de la base de dades
- **charset**: Joc de caràcters per a la connexió

**Bloc try-catch per evitar mostrar contrasenya:**
```php
} catch (PDOException $e) {
    // En cas d'error, no mostrem el missatge complet (podria contenir informació sensible)
    // En producció, hauríem de logar l'error a un fitxer segur
    error_log("Error de connexió a la base de dades: " . $e->getMessage());
    
    // Mostrem un missatge genèric a l'usuari
    die("Error de connexió a la base de dades. Si us plau, contacti amb l'administrador.");
}
```

**Explicació:** El bloc try-catch captura errors de connexió sense mostrar informació sensible com la contrasenya. Es fa un log de l'error per a l'administrador però es mostra un missatge genèric a l'usuari.

#### 5.2 Prepared Statements per evitar SQL Injection

**Fitxer:** `includes/auth.php`
**Ubicació:** Línies 44-49
**Snippet:**
```php
$sql = "INSERT INTO users (email, password, first_name, last_name, role, department_id)
        VALUES (:email, :password, :first_name, :last_name, 'employee', :department_id)";

$stmt = executeQuery($sql, [
    ':email' => $email,
    ':password' => $hashedPassword,
    ':first_name' => $firstName,
    ':last_name' => $lastName,
    ':department_id' => $departmentId
]);
```

**Explicació:** Aquesta tècnica evita atacs d'Injecció SQL perquè:
1. **Separació de dades i codi**: El SQL i les dades van per separat
2. **Placeholders**: Els paràmetres (:email, :password, etc.) són placeholders segurs
3. **Escapament automàtic**: PDO escapa automàticament els valors
4. **Tipus de dades**: PDO valida els tipus de dades dels paràmetres
5. **Precompilació**: El SQL es precompila, fent impossible la injecció

### Tasca 6: Operacions CRUD i Rendiment

#### 6.1 Sentències DDL i DML

**DDL (Data Definition Language):**
**Fitxer:** `database/schema.sql`
**Ubicació:** Línies 4-5
**Snippet:**
```sql
CREATE DATABASE IF NOT EXISTS time_tracking CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE time_tracking;
```

**Explicació:** Aquestes sentències DDL creen la base de dades i configuren el charset. S'utilitza `exec()` per aquestes operacions ja que no necessiten paràmetres i són sentències de definició.

**DML (Data Manipulation Language):**
**Fitxer:** `includes/auth.php`
**Ubicació:** Línies 44-49
**Snippet:**
```php
$sql = "INSERT INTO users (email, password, first_name, last_name, role, department_id)
        VALUES (:email, :password, :first_name, :last_name, 'employee', :department_id)";

$stmt = executeQuery($sql, [
    ':email' => $email,
    ':password' => $hashedPassword,
    ':first_name' => $firstName,
    ':last_name' => $lastName,
    ':department_id' => $departmentId
]);
```

**Explicació:** Aquesta sentència DML insereix dades a la base de dades. S'utilitza `execute()` perquè:
- **Paràmetres**: La sentència té placeholders que necessiten ser substituïts
- **Prepared statements**: Es prepara la sentència abans d'executar-la
- **Seguretat**: Els paràmetres s'escapen automàticament

#### 6.2 Consultes SELECT amb fetchAll()

**Fitxer:** `includes/functions.php`
**Ubicació:** Línies 330-337
**Snippet:**
```php
$sql = "SELECT u.id, u.email, u.first_name, u.last_name, u.role, u.department_id,
               u.hire_date, u.daily_hours_target, u.is_active, u.created_at,
               d.name as department_name
        FROM users u
        LEFT JOIN departments d ON u.department_id = d.id
        WHERE u.id = :id LIMIT 1";

$stmt = executeQuery($sql, [':id' => $userId]);
return $stmt->fetch();
```

**Explicació:** Aquesta consulta utilitza `fetch()` en lloc de `fetchAll()` perquè només es vol un registre (LIMIT 1). `fetch()` és més eficient per a consultes que retornen un sol registre.

**Consulta que utilitza fetchAll():**
**Fitxer:** `includes/functions.php`
**Ubicació:** Línies 350-356
**Snippet:**
```php
$sql = "SELECT p.id, p.name, p.description, p.status, p.budget_hours,
               pm.role_in_project, pm.assigned_hours
        FROM projects p
        JOIN project_members pm ON p.id = pm.project_id
        WHERE pm.user_id = :user_id AND p.status = 'active'
        ORDER BY p.name";

$stmt = executeQuery($sql, [':user_id' => $userId]);
return $stmt->fetchAll();
```

**Explicació:** Aquesta consulta utilitza `fetchAll()` perquè pot retornar múltiples projectes. És eficient per a llistats de resultats.

#### 6.3 Eficiència demanant columnes específiques

**Fitxer:** `includes/functions.php`
**Ubicació:** Línies 350-356
**Snippet:**
```php
$sql = "SELECT p.id, p.name, p.description, p.status, p.budget_hours,
               pm.role_in_project, pm.assigned_hours
        FROM projects p
        JOIN project_members pm ON p.id = pm.project_id
        WHERE pm.user_id = :user_id AND p.status = 'active'
        ORDER BY p.name";
```

**Explicació:** És més eficient demanar columnes específiques en lloc de l'asterisc (*) perquè:
1. **Menys dades transferides**: Només es transmeten les columnes necessàries
2. **Menys memòria**: El servidor i el client utilitzen menys memòria
3. **Millor rendiment**: Menys càrrega per al servidor de base de dades
4. **Caching més eficient**: Els resultats són més petits i es poden emmagatzemar millor en memòria cau
5. **Independència**: El codi no depèn de l'ordre o nombre de columnes de la taula

**Comparació amb asterisc:**
```sql
-- MENYS EFICIENT
SELECT * FROM projects WHERE status = 'active';

-- MÉS EFICIENT
SELECT id, name, description, status, budget_hours FROM projects WHERE status = 'active';
```

### Conclusions

Aquest projecte implementa bones pràctiques de seguretat i rendiment en una aplicació web PHP + MySQL:

1. **Seguretat**: Validació d'entrades, prepared statements, xifrat de contrasenyes
2. **Gestió de sessions**: Configuració segura, eliminació correcta de sessions
3. **Connexió a BD**: Gestió d'errors, opcions de seguretat en PDO
4. **Rendiment**: Consultes eficients, columnes específiques, índexs adequats
5. **Arquitectura**: Separació de capes, funcions reutilitzables, codi mantenible

L'aplicació ofereix un sistema complet de tracking d'hores amb gestió d'usuaris, projectes, fitxatges i reports, tot mantenint un alt nivell de seguretat i bones pràctiques de programació.