USTA TOP — ISHGA TUSHIRISH YO'RIQNOMASI
========================================

TALABLAR
- Windows kompyuter
- XAMPP (Apache va MySQL)
- Brauzer

1. ZIP faylni oching.
2. Ichidagi "usta_top" papkasini XAMPP o'rnatilgan joydagi htdocs ichiga ko'chiring.
   Odatda manzil: C:\xampp\htdocs\usta_top
3. XAMPP Control Panel dasturini oching.
4. Apache va MySQL yonidagi Start tugmalarini bosing.
5. Brauzerda http://localhost/phpmyadmin manzilini oching.
6. Import bo'limiga o'ting, database.sql faylini tanlang va Go/Bajarish tugmasini bosing.
   Natijada usta_top nomli baza va jadvallar yaratiladi.
7. Brauzerda http://localhost/usta_top/setup.php manzilini oching.
8. Admin yaratildi degan xabar chiqadi. Admin login:
   Login/telefon: admin
   Parol: Admin123!
9. XAVFSIZLIK UCHUN setup.php faylini o'chiring.
10. Sayt: http://localhost/usta_top

FUNKSIYALAR
- Mijoz va usta uchun umumiy ro'yxatdan o'tish sahifasi.
- Telefon yoki login va parol orqali kirish.
- Usta arizasi admin tasdig'idan o'tadi.
- Admin ustani tasdiqlashi yoki rad etishi mumkin.
- Mijoz buyurtma beradi va pending holatida bekor qilishi mumkin.
- Usta buyurtmani qabul qiladi, ishni boshlaydi va yakunlaydi.
- Buyurtma bilan bog'langan chat mavjud.
- Yakunlangan buyurtmaga mijoz 1-5 yulduz va izoh qoldiradi.
- Usta profili, mutaxassisligi, tajribasi, hududi va narxi ko'rsatiladi.
- To'lov naqd pulda, xizmatdan keyin ustaga bevosita amalga oshiriladi.
- Telefon/planshet/kompyuterga moslashuvchan dizayn.

MUHIM ESLATMA
Bu o'quv loyihasi uchun tayyorlangan ishlaydigan boshlang'ich versiya.
SMS tasdiqlash, onlayn to'lov, haqiqiy telefon qo'ng'irog'i, real vaqt chat,
xaritada geolokatsiya va to'liq tarjima lug'ati tashqi xizmatlar/API talab qiladi
va ushbu versiyaga ulanmagan. Chat xabarlarini sahifani yangilab ko'rasiz.
Mijoz "avtomatik tavsiya"ni tanlasa buyurtma ustasiz umumiy navbatga tushadi;
admin yoki mijoz chat/usta tanlash orqali keyingi bosqichda biriktirish mumkin.
Usta kabinetida faqat unga biriktirilgan buyurtmalar chiqadi.

ADMIN PAROLI
Birinchi kirishda parolni o'zgartiring. Demo login: admin
Demo parol: Admin123!
