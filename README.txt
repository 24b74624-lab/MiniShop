MINISHOP — PHP + MYSQL (ЖАҢАРТЫЛҒАН СОҢҒЫ НҰСҚА)

ОРНАТУ
1. XAMPP Control Panel ашыңыз. Apache және MySQL іске қосулы болсын.
2. ZIP ішіндегі MiniShop папкасын толық күйінде C:\xampp\htdocs\ ішіне көшіріңіз.
3. Сайттың мекенжайы: http://localhost/MiniShop/
4. MySQL XAMPP-та 3307 портында жұмыс істеуі керек. Бұл нұсқада config.php 127.0.0.1:3307 арқылы қосылады.
5. phpMyAdmin: http://localhost/phpmyadmin/ . Егер база бұрыннан mini_shop болып жасалған болса, қайта импорттаудың қажеті жоқ.
6. Жаңа база керек болса ғана phpMyAdmin > Import арқылы database/mini_shop.sql файлын бір рет импорттаңыз.

МАҢЫЗДЫ
- Бұрыннан бар mini_shop базасын өшірмеңіз.
- SQL файлын қайта-қайта импорттамаңыз: бастапқы өнімдер қайталанып қосылуы мүмкін.
- Егер root пайдаланушысының паролі бос болмаса, config.php ішіндегі $password мәнін өзгертіңіз.
- XAMPP MySQL порты 3307 емес болса, config.php ішіндегі $port мәнін өз портыңызға сәйкестендіріңіз.

ФУНКЦИЯЛАР
- Тіркелу, кіру, шығу (жоғарғы мәзірде Шығу батырмасы).
- PHP Session, password_hash/password_verify.
- Каталог, іздеу, категория, баға диапазоны, сұрыптау, беттеу.
- Себет, тауар санын өзгерту/алып тастау, localStorage.
- Таңдаулылар, жеке стилист, MINI10 промокоды (10% демо жеңілдік).
- Тапсырыс рәсімдеу, Kaspi/карта демо таңдау, жеткізу түрлері, тапсырыстар тарихы.
- Әкімші панелінде тауар қосу, өзгерту және өшіру (CRUD).
- PDO prepared statements және серверлік тексерулер.

ӘКІМШІ ҚҰҚЫҒЫН БЕРУ
1. Сайтта кәдімгі аккаунт тіркеңіз.
2. phpMyAdmin > mini_shop > SQL бөліміне кіріңіз.
3. Мына сұраныста email-ді өз аккаунтыңыздың email-іне ауыстырып орындаңыз:
   UPDATE users SET role='admin' WHERE email='you@example.com';
4. Сайттан шығып, қайта кіріңіз.
5. http://localhost/MiniShop/admin/products.php ашыңыз.

ТӨЛЕМ ТУРАЛЫ
Kaspi және карта таңдау — оқу жобасына арналған демонстрациялық режим. Нақты төлем алынбайды.

ҚАУІПСІЗДІК ЕСКЕРТУІ
Бұл жоба жергілікті оқу/демонстрация ортасына арналған. Интернетке жарияламас бұрын config.php ішіндегі деректерді, қате хабарламаларын, HTTPS, CSRF қорғанысын және төлем интеграциясын production деңгейіне дайындау қажет.


ЖАҢАРТУ — 3D VIRTUAL FITTING ROOM
- index.php ішінде 3D киім ауыстыру бөлімі қосылды.
- assets/js/tryon3d.js Three.js арқылы 3D манекен, сүйреп айналдыру, үстіңгі/төменгі киім және түс таңдауын басқарады.
- assets/js/app.js таңдаулыларды қауіпсіз localStorage арқылы сақтайды; таңдаулы санын, өшіруді және ашуды қолдайды.
- Three.js CDN арқылы жүктеледі, сондықтан 3D бөлімін пайдалану үшін интернет қажет.
- 3D киім құны демонстрациялық баға. Себетке тек products кестесінде бар нақты тауарлар қосылады. Толық образды себетке қосу үшін каталогқа шалбар/белдемше/шорты сияқты нақты тауарларды да енгізу қажет.


3D FITTING ROOM UPDATE
----------------------
The fitting room now loads a realistic female GLB base model (CC0) from Grab3D.
Internet access is required for the first load because the GLB is hosted remotely.
Model page and license details:
https://grab3d.com/models/characters/woman-base-character/
Direct GLB:
https://grab3d.com/dl/woman-base-character/woman-base-character.glb

The fitting-room garments are interactive 3D preview layers. They are visual
demonstrations, not a cloth simulation or body-measured virtual try-on.
To use the model offline, download the GLB from the direct link above and save
it as:
assets/3d/woman-base-character.glb

This archive is arranged so that its contents go directly inside:
C:\xampp\htdocs\MiniShop_PHP_Final_3D_FIXED
