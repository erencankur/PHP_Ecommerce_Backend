INSERT INTO CATEGORY_ATTRIBUTES (category_id, attribute_name, attribute_description) VALUES

-- *** *** *** Genel (100)
(100, 'Marka', NULL),
(100, 'Model / Seri Adı', NULL),
(100, 'Ürün Adı / Başlığı', NULL),
(100, 'Renk / Desen', NULL),
(100, 'Malzeme / Kumaş / İçerik', NULL),
(100, 'Ürün Boyutları (Ölçüler)', NULL),
(100, 'Ürün Ağırlığı', NULL),
(100, 'Üretim Yeri (Menşei)', NULL),
(100, 'Garanti Süresi / Şartları', NULL),
(100, 'Kutu İçeriği / Paket İçeriği', NULL),
(100, 'Barkod / SKU / Stok Kodu', 'Satıcıya ait takip kodu veya ürünün barkodu'),
(100, 'Ürün Açıklaması', 'Detaylı'),
(100, 'Satışa Uygunluk / Son Kullanma Tarihi', 'Gıda, kozmetik vb. için'),

-- *** *** Anne ve Çocuk (01)
-- *** Anne ve Bebek Bakımı (0101)
-- Bebek Bakımı (010101)
(010101, 'Hedef Yaş Aralığı', '0-3 ay, 3-6 ay, 6-12 ay vb.'),
(010101, 'Ürün Tipi', 'Pişik kremi, vücut losyonu, bebek yağı vb.'),
(010101, 'Cilt Tipi', 'Hassas, normal vb.'),
(010101, 'Kullanım Şekli / Talimatları', NULL),
(010101, 'İçerik / Formül', 'Paraben içermiyor mu, organik mi vb.'),

-- Bebek Banyo (010102)
(010102, 'Ürün Türü', 'Bebek şampuanı, bebek sabunu, banyo seti vb.'),
(010102, 'Hedef Yaş Aralığı', NULL),
(010102, 'Cilt Tipi', 'Hassas, normal vb.'),
(010102, 'Koku / Parfüm Durumu', 'Parfümlü, parfümsüz'),
(010102, 'Dermatolojik Test', 'Test edilmiş mi, hipoalerjenik mi?'),

-- Bebek Bezi (010103)
(010103, 'Beden / Numara', '1,2,3,4,5 vb.'),
(010103, 'Kilo Aralığı', '2-5 kg, 4-9 kg vb.'),
(010103, 'Paket İçi Adet', NULL),
(010103, 'Emicilik / Ek Özellikler', 'Ekstra kuruluk, sızdırmaz bariyer vb.'),
(010103, 'Cilt Dostu Özellikler', 'Parfümsüz, hipoalerjenik vb.'),

-- Alıştırma Bardağı (010104)
(010104, 'Kapasite', 'ml'),
(010104, 'Malzeme', 'Plastik, silikon uç, çelik vb.'),
(010104, 'Isı Dayanımı', 'Sıcak / soğuk'),
(010104, 'Sızdırmazlık Özelliği', NULL),
(010104, 'Yaş Aralığı', '6 ay+, 12 ay+ vb.'),

-- Bebek Maması (010105)
(010105, 'Yaş Aralığı', '0-6 ay, 6-12 ay, 1 yaş+ vb.'),
(010105, 'Mama Tipi', 'Devam sütü, tahıllı mama, özel mama vb.'),
(010105, 'Gramaj / Paket Boyutu', NULL),
(010105, 'İçerik / Formülasyon', 'Glütensiz, laktozsuz, organik vb.'),
(010105, 'Son Kullanma Tarihi', NULL),

-- Bebek Ek Besin (010106)
(010106, 'Yaş Aralığı', NULL),
(010106, 'Ürün Türü', 'Sebze püresi, meyve püresi, yoğurt vb.'),
(010106, 'İçindekiler', 'Organik, ilave şeker vb.'),
(010106, 'Gramaj', NULL),
(010106, 'Son Kullanma Tarihi', NULL),

-- Bebek Temizlik (010107)
(010107, 'Ürün Türü', 'Islak mendil, temizlik spreyi, şampuan vb.'),
(010107, 'Koku / Parfüm', 'Var / Yok'),
(010107, 'Cilt Dostu Özellikler', 'Hipoalerjenik, alkol içermez vb.'),

-- Beslenme Aksesuarı (010108)
(010108, 'Ürün Tipi', 'Mama kaşığı, mama tabağı, suluk vb.'),
(010108, 'Malzeme', 'Silikon, plastik, paslanmaz çelik vb.'),
(010108, 'Yaş Aralığı', NULL),
(010108, 'Sterilizasyon', 'Bulaşık makinesinde yıkanabilir mi vb.'),

-- Biberon ve Emzik (010109)
(010109, 'Biberon Kapasitesi', 'ml'),
(010109, 'Emzik Ucu Malzemesi', 'Silikon, kauçuk vb.'),
(010109, 'Akış Hızı', 'Yavaş, orta, hızlı'),
(010109, 'BPA İçermez Özelliği', NULL),

-- Islak Mendil (010110)
(010110, 'Paket İçi Adet', NULL),
(010110, 'İçerik', 'Alkol, parfüm, parabensiz vb.'),
(010110, 'Cilt Tipi', 'Hassas, normal'),

-- Mama Önlüğü (010111)
(010111, 'Malzeme', 'Pamuk, silikon, PVC vb.'),
(010111, 'Yaş Aralığı', NULL),
(010111, 'Su Geçirmezlik', NULL),

-- *** Araç Gereç (0102)
-- Bebek Arabası (010201)
(010201, 'Kullanım Yaşı / Kilo Kapasitesi', NULL),
(010201, 'Katlanma Özelliği', 'Tek elle katlanma, baston tipi vb.'),
(010201, 'Ağırlık', NULL),
(010201, 'Süspansiyon / Tekerlek Özellikleri', NULL),
(010201, 'Emniyet Kemeri Tipi', '5 nokta, 3 nokta vb.'),

-- Mama Sandalyesi (010202)
(010202, 'Kullanım Yaşı / Kilo Kapasitesi', NULL),
(010202, 'Malzeme', 'Ahşap, plastik, metal vb.'),
(010202, 'Yükseklik Ayarı', 'Var / Yok'),
(010202, 'Güvenlik Kemeri', '5 nokta, 3 nokta vb.'),
(010202, 'Tepsi Özelliği', 'Çıkarılabilir, bulaşık makinesinde yıkanabilir'),

-- Oto Koltuğu (010203)
(010203, 'Kullanım Aralığı', '0-13 kg, 9-18 kg vb.'),
(010203, 'ISOFIX Desteği', 'Var / Yok'),
(010203, 'Emniyet Standartı', 'ECE R44/04 vb.'),
(010203, 'Baş Desteği / Yatma Pozisyonu', NULL),

-- Yürüteç (010204)
(010204, 'Kullanım Yaşı', NULL),
(010204, 'Yükseklik Ayarı', NULL),
(010204, 'Oyuncak / Aktivite Paneli', 'Var / Yok'),
(010204, 'Tekerlek Kilidi / Güvenlik Özellikleri', NULL),

-- Ana Kucağı (010205)
(010205, 'Kullanım Aralığı', 'Kilo veya yaş'),
(010205, 'Titreşim / Sallanma Özelliği', 'Var / Yok'),
(010205, 'Taşıma Kapasitesi', NULL),
(010205, 'Emniyet Kemeri', NULL),

-- Bebek Bakım Çantası (010206)
(010206, 'Bölme / Göz Sayısı', NULL),
(010206, 'Termal Bölme', 'Biberon için'),
(010206, 'Malzeme', 'Su geçirmez, leke tutmaz vb.'),
(010206, 'Omuz Askısı / Sırt Tipi', NULL),

-- Bebek Güvenlik (010207)
(010207, 'Ürün Tipi', 'Köşe koruyucu, priz koruyucu, kapı stoperi vb.'),
(010207, 'Montaj Şekli', 'Yapıştırmalı, vidalı vb.'),
(010207, 'Malzeme', NULL),

-- Park Yatak ve Oyun Parkı (010208)
(010208, 'Kullanım Yaşı / Kilo Kapasitesi', NULL),
(010208, 'Katlanma Özelliği', NULL),
(010208, 'Yan File / Hava Alabilirlik', NULL),
(010208, 'Ek Aksesuarlar', 'Alt değiştirme ünitesi, cibinlik vb.'),

-- Portbebe Kanguru ve Sling (010209)
(010209, 'Taşıma Kapasitesi', 'Kilo'),
(010209, 'Taşıma Şekli', 'Önde, arkada, yanda'),
(010209, 'Ergonomik Özellikler', 'Omurga desteği vb.'),
(010209, 'Malzeme / Kumaş', NULL),

-- *** Bebek (0103)
(0103, 'Beden / Yaş Aralığı', '0-3 ay, 3-6 ay vb.'),
(0103, 'Malzeme (Kumaş)', 'Pamuk, organik pamuk vb.'),
(0103, 'Kalıp', 'Dar, normal, bol'),
(0103, 'Paket İçeriği', '2’li, 3’lü set vb.'),
(0103, 'Yıkama Talimatları', NULL),

-- Badi ve Zıbın (010301)
(010301, 'Kol Tipi', 'Kısa kol, uzun kol, askılı'),
(010301, 'Kapama Şekli', 'Omuzdan çıtçıtlı, alttan çıtçıtlı vb.'),

-- Bebek Patiği (010302)
(010302, 'Taban Malzemesi', 'Kaymaz taban vb.'),
(010302, 'Yaş / Numara', NULL),

-- Bebek Takımı (010303)
(010303, 'Takım İçeriği', 'Üst, alt, şapka vb.'),
(010303, 'Kullanım Mevsimi', 'Yazlık, kışlık vb.'),

-- Elbise (010304)
(010304, 'Kol Tipi / Boyu', NULL),
(010304, 'Astarlı / Astarsız', NULL),

-- Hastane Çıkışı (010305)
(010305, 'Parça Sayısı', '5’li, 10’lu vb.'),
(010305, 'İçerik', 'Eldiven, şapka, zıbın vb.'),

-- Şort (010306)
(010306, 'Bel Tipi', 'Lastikli, düğmeli vb.'),

-- Tişört ve Atlet (010307)
(010307, 'Kol Tipi', 'Kısa, uzun'),
(010307, 'Yaka Tipi', 'Bisiklet, V yaka vb.'),

-- Tulum ve Salopet (010308)
(010308, 'Kapama Şekli', 'Fermuarlı, çıtçıtlı vb.'),

-- Yenidoğan (010309)
(010309, 'Set İçeriği', 'Genelde zıbın, şapka, eldiven vb.'),
(010309, 'Cilt Dostu Kumaş', 'Organik pamuk vb.'),

-- *** Erkek Çocuk (0104)
-- Akülü Araba (010401)
(010401, 'Yaş Aralığı', NULL),
(010401, 'Maksimum Taşıma Kapasitesi', NULL),
(010401, 'Şarj Süresi', NULL),
(010401, 'Hız', NULL),

-- Eşofman (010402)
(010402, 'Üst-Alt Takım', NULL),
(010402, 'Paça Tipi', NULL),
(010402, 'Kumaş Türü', NULL),

-- Gömlek (010403)
(010403, 'Kol Boyu', NULL),
(010403, 'Yaka Tipi', NULL),
(010403, 'Desen', NULL),

-- Günlük Ayakkabı (010404)
(010404, 'Numara Aralığı', NULL),
(010404, 'Taban Malzemesi', NULL),
(010404, 'Bağlama Tipi', NULL),

-- İç Giyim ve Pijama (010405)
(010405, 'Parça Sayısı', NULL),
(010405, 'Kumaş', NULL),

-- Kumandalı Araba (010406)
(010406, 'Yaş Aralığı', NULL),
(010406, 'Pil Tipi', NULL),
(010406, 'Uzaktan Kumanda Mesafesi', NULL),

-- Mont (010407)
(010407, 'Kapüşonlu mu', NULL),
(010407, 'Su Geçirmezlik', NULL),
(010407, 'Astar', NULL),

-- Okul Çantası (010408)
(010408, 'Hacim', NULL),
(010408, 'Omurga Desteği', NULL),
(010408, 'Bölme Sayısı', NULL),

-- Oyuncak Traktör (010409)
(010409, 'Malzeme', NULL),
(010409, 'Boyut', NULL),
(010409, 'Yaş Aralığı', NULL),

-- Şort (010410)
(010410, 'Kumaş', NULL),
(010410, 'Beden', NULL),
(010410, 'Mevsimsel Özellikler', NULL),

-- Spor Ayakkabı (010411)
(010411, 'Kumaş', NULL),
(010411, 'Beden', NULL),
(010411, 'Mevsimsel Özellikler', NULL),

-- Sweatshirt (010412)
(010412, 'Kumaş', NULL),
(010412, 'Beden', NULL),
(010412, 'Mevsimsel Özellikler', NULL),

-- Tişört ve Atlet (010413)
(010413, 'Kumaş', NULL),
(010413, 'Beden', NULL),
(010413, 'Mevsimsel Özellikler', NULL),

-- *** Kız Çocuk (0105)
-- Çocuk Oyun Evi (010501)
(010501, 'Malzeme', 'Plastik, ahşap'),
(010501, 'Kurulum Boyutları', NULL),
(010501, 'Yaş Aralığı', NULL),

-- Elbise (010502)
(010502, 'Kol Boyu', NULL),
(010502, 'Yaka Tipi', NULL),
(010502, 'Desen', NULL),

-- Eşofman (010503)
(010503, 'Üst-Alt Takım', NULL),
(010503, 'Paça Tipi', NULL),
(010503, 'Kumaş Türü', NULL),

-- Günlük Ayakkabı (010504)
(010504, 'Numara Aralığı', NULL),
(010504, 'Taban Malzemesi', NULL),
(010504, 'Bağlama Tipi', NULL),

-- Oyuncak Bebek (010505)
(010505, 'Malzeme', NULL),
(010505, 'Boyut', NULL),
(010505, 'Ek Parçalar', NULL),

-- Oyuncak Mutfak (010506)
(010506, 'Malzeme', NULL),
(010506, 'Boyut', NULL),
(010506, 'Ek Parçalar', NULL),

-- Şort (010507)
(010507, 'Kumaş', NULL),
(010507, 'Beden', NULL),
(010507, 'Mevsimsel Özellikler', NULL),

-- Spor Ayakkabı (010508)
(010508, 'Kumaş', NULL),
(010508, 'Beden', NULL),
(010508, 'Mevsimsel Özellikler', NULL),

-- Sweatshirt (010509)
(010509, 'Kumaş', NULL),
(010509, 'Beden', NULL),
(010509, 'Mevsimsel Özellikler', NULL),

-- Tayt (010510)
(010510, 'Kumaş', NULL),
(010510, 'Beden', NULL),
(010510, 'Mevsimsel Özellikler', NULL),

-- T-shirt (010511)
(010511, 'Kumaş', NULL),
(010511, 'Beden', NULL),
(010511, 'Mevsimsel Özellikler', NULL),

-- *** Oyuncak (0106)
-- Ahşap Oyuncaklar (010601)
(010601, 'Malzeme', 'Ahşap vb.'),
(010601, 'Parça Sayısı', NULL),
(010601, 'Yaş Aralığı', NULL),

-- Bahçe ve Dış Mekan Oyuncakları (010602)
(010602, 'Kullanım Alanı', 'Bahçe, plaj vb.'),
(010602, 'Malzeme', 'Ahşap vb.'),
(010602, 'Boyut', NULL),

-- Bebek ve Okul Öncesi Ürünleri (010603)
(010603, 'Yaş Aralığı', '0-3, 3-6 vb.'),
(010603, 'Eğitici Özellikler', NULL),
(010603, 'Parça Sayısı', NULL),

-- Çocuk Puzzle (010604)
(010604, 'Parça Sayısı', NULL),
(010604, 'Malzeme', NULL),
(010604, 'Zorluk Seviyesi', NULL),

-- Eğitici Oyunlar (010605)
(010605, 'Konu', 'Matematik, dil, mantık vb.'),
(010605, 'Parça / Kart Sayısı', NULL),

-- Figür Oyuncakları (010606)
(010606, 'Karakter / Tema', NULL),
(010606, 'Boyut', NULL),
(010606, 'Malzeme', NULL),

-- Oyuncak Araba (010607)
(010607, 'Boyut', NULL),
(010607, 'Çalışma Şekli', 'Çek bırak, kumandalı vb.'),

-- Oyuncak Bebek (010608)
(010608, 'Boyut', NULL),
(010608, 'Ek Aksesuarlar', NULL),
(010608, 'Malzeme', NULL),

-- Oyun Hamuru (010609)
(010609, 'Renk Sayısı', NULL),
(010609, 'Gramaj', NULL),
(010609, 'İçerik', 'Toksik madde içermez vb.'),

-- Pedallı Oyuncaklar (010610)
(010610, 'Yaş Aralığı', NULL),
(010610, 'Malzeme', NULL),
(010610, 'Fren Sistemi', NULL),

-- Peluş Ürünleri (010611)
(010611, 'Boyut (cm)', NULL),
(010611, 'İç Dolgu Malzemesi', NULL),
(010611, 'Yıkanılabilirlik', NULL),

-- Yapı Oyuncakları (010612)
(010612, 'Parça Sayısı', NULL),
(010612, 'Yaş Aralığı', NULL),
(010612, 'Tema', 'Kale, araba vb.'),

-- *** *** Erkek (02)
(02, 'Beden', 'S, M, L, XL vb.'),
(02, 'Kalıp', 'Slim fit, regular fit vb.)'),
(02, 'Malzeme / Kumaş', 'Pamuk, polyester, deri vb.'),
(02, 'Renk', NULL),
(02, 'Desen', 'Düz, çizgili, ekoseli vb.'),
(02, 'Mevsim', 'Yazlık, kışlık vb.'),
(02, 'Yıkama Talimatları', NULL),

-- *** Ayakkabı (0201)
(0201, 'Numara', '39-45 vb.'),
(0201, 'Materyal (Dış / İç)', 'Deri, suni deri, tekstil vb.'),
(0201, 'Taban Malzemesi', 'Kauçuk, poliüretan vb.'),
(0201, 'Kullanım Alanı', 'Günlük, klasik, spor vb.'),
(0201, 'Topuk Boyu', 'Varsa'),

-- *** Giyim (0202)
(0202, 'Astarlılık', NULL),
(0202, 'Su geçirmezlik', NULL),
(0202, 'Kapüşon', NULL),
(0202, 'Cep sayısı', NULL),
(0202, 'Paça Tipi', 'Dar, düz vb.'),
(0202, 'Bel Yüksekliği', 'Normal, yüksek vb.'),
(0202, 'Takım İçeriği', 'Ceket + Pantolon + Yelek?'),
(0202, 'Drop değeri', '6, 7 vb.'),

-- *** İç Giyim (0203)
(0203, 'Ürün Tipi', 'Atlet, boxer, külot, pijama'),
(0203, 'Paket İçeriği', '2’li, 3’lü vb.'),
(0203, 'Kumaş Türü', 'Pamuk, modal vb.'),
(0203, 'Bel Lastiği Özelliği', 'Boxer için'),

-- *** Kişisel Bakım (0204)
(0204, 'Ürün Türü', 'Parfüm, tıraş bıçağı, tıraş sonrası bakım vb.'),
(0204, 'Hacim / Gramaj', 'Parfüm için ml, krem için ml/gr'),
(0204, 'Cilt Tipi', 'Hassas, normal vb.'),
(0204, 'Koku / Nota Bilgisi', 'Parfüm için'),

-- *** Saat & Aksesuar (0205)
(0205, 'Kasa Çapı', 'mm'),
(0205, 'Kasa / Kordon Malzemesi', 'Çelik, deri vb.'),
(0205, 'Su Geçirmezlik', 'ATM değeri'),
(0205, 'Makine Tipi', 'Quartz, otomatik vb.'),
(0205, 'Malzeme', NULL),
(0205, 'Boyut', NULL),
(0205, 'Renk', NULL),
(0205, 'Ayarlanabilirlik', NULL),

-- *** *** Kadın (03)
-- *** Aksesuar & Çanta (0301)
-- Çanta (030101)
(030101, 'Boyut', NULL),
(030101, 'Askı Tipi', 'Omuz askılı, el çantası vb.'),
(030101, 'Kapama Tipi', 'Fermuar, çıtçıt vb.'),
(030101, 'Malzeme', 'Deri, suni deri, kanvas vb.'),
(030101, 'Renk', NULL),

-- Cüzdan (030102)
(030102, 'Kartlık sayısı', NULL),
(030102, 'Fermuarlı bölme', NULL),
(030102, 'Malzeme', NULL),

-- Saat (030103)
(030103, 'Kasa Çapı', NULL),
(030103, 'Kordon Malzemesi', NULL),
(030103, 'Su Geçirmezlik', NULL),

-- Şapka (030104)
(030104, 'Model', 'Şapka, bere, kasket vb.'),
(030104, 'Malzeme', NULL),
(030104, 'Beden', NULL),

-- Takı (030105)
(030105, 'Tür', 'Kolye, bileklik, küpe vb.'),
(030105, 'Malzeme', 'Altın kaplama, gümüş, çelik vb.'),
(030105, 'Taş', 'Zirkon, swarovski vb.'),

-- *** Ayakkabı (0302)
(0302, 'Numara', '36-41 vb.'),
(0302, 'Dış / İç Malzeme', NULL),
(0302, 'Topuk Tipi / Topuk Boyu', 'Topuklu modeller için'),
(0302, 'Taban Malzemesi', NULL),
(0302, 'Kullanım Alanı', 'Günlük, abiye, spor vb.'),

-- *** Giyim (0303)
(0303, 'Beden', NULL),
(0303, 'Kalıp', NULL),
(0303, 'Kumaş', NULL),
(0303, 'Renk', NULL),
(0303, 'Desen', NULL),
(0303, 'Yıkama Talimatları', NULL),
(0303, 'Mevsimsel özellik', NULL),
(0303, 'Astarlı / astarsız', NULL),
(0303, 'Kapama tipi', 'Fermuar, düğme vb.'),
(0303, 'Kol boyu', NULL),

-- *** İç Giyim (0304)
(0304, 'Kumaş', 'Pamuk, saten vb.'),
(0304, 'Parça sayısı', '2’li, 3’lü'),
(0304, 'Desen', NULL),

-- *** Kozmetik (0305)
-- Cilt Bakımı (030501)
(030501, 'Ürün türü', 'Krem, serum, maske vb.'),
(030501, 'Cilt tipi', NULL),
(030501, 'Kullanım talimatı', NULL),

-- Parfüm (030502)
(030502, 'Hacim (ml)', NULL),
(030502, 'Koku notaları', NULL),
(030502, 'Kalıcılık', NULL),

-- Makyaj (030503)
(030503, 'Ürün türü', 'Fondöten, maskara, ruj vb.'),
(030503, 'Renk tonları', NULL),
(030503, 'Cilt tipi uyumu', NULL),

-- Saç Bakımı (030504)
(030504, 'Ürün türü', 'Şampuan, krem, maske vb.'),
(030504, 'Saç tipi', 'Kuru, yağlı vb.'),
(030504, 'İçerik', NULL),

-- *** *** Ev & Mobilya (04)
-- *** Aydınlanma (0401)
(0401, 'Boyut', 'Yükseklik, çap vb.'),
(0401, 'Duy Tipi', 'E27, E14 vb.'),
(0401, 'Malzeme', 'Metal, ahşap, cam vb.'),
(0401, 'Işık Rengi', 'Sarı, beyaz vb.'),

-- *** Banyo (0402)
(0402, 'Malzeme', 'Pamuk, mikrofiber, seramik vb.'),
(0402, 'Boyut', 'Havlu ölçüleri, paspas ölçüleri'),
(0402, 'Set İçeriği', '2’li, 4’lü vb.'),

-- *** Ev Dekorasyonu (0403)
(0403, 'Boyut / Çap', NULL),
(0403, 'Malzeme', 'Ahşap, metal, plastik vb.'),
(0403, 'Montaj Şekli', 'Duvara asmalı, masa üstü vb.'),

-- *** Ev Gereçleri (0404)
(0404, 'Malzeme', 'Plastik, metal vb.'),
(0404, 'Boyut / Kapasite', 'Lt, kg vb.'),

-- *** Ev Tekstili (0405)
(0405, 'Ölçüler', NULL),
(0405, 'Kumaş / Malzeme', 'Pamuk, polyester vb.'),
(0405, 'Desen / Renk', NULL),

-- *** Mobilya (0406)
(0406, 'Malzeme', 'Ahşap, MDF, sunta, metal vb.'),
(0406, 'Ölçüler', NULL),
(0406, 'Kurulum', 'Kendin kur, montaj hizmeti vb.'),
(0406, 'Kumaş', 'Kadife, nubuk, deri vb.'),

-- *** Otomobil ve Motosiklet (0407)
(0407, 'Boyut / Ebat', 'Lastik ölçüleri, kask bedeni vb.'),
(0407, 'Uyumlu Marka / Model', NULL),
(0407, 'Malzeme', 'Çelik, alüminyum, plastik vb.'),

-- *** Sofra ve Mutfak (0408)
(0408, 'Malzeme', 'Porselen, cam, çelik vb.'),
(0408, 'Parça Sayısı', NULL),
(0408, 'Bulaşık Makinesinde Yıkanılabilirlik', NULL),

-- *** Yapı Market (0409)
(0409, 'Amper', NULL),
(0409, 'Amper', NULL),
(0409, 'Kullanım Alanı', NULL),
(0409, 'Malzeme / Kaplama', NULL),

-- *** *** Kozmetik (05)
-- *** Cilt Bakımı (0501)
(0501, 'Cilt Tipi', 'Kuru, yağlı, karma, hassas vb.'),
(0501, 'Hacim / Gramaj', NULL),
(0501, 'İçerik', 'Organik, paraben içermiyor vb.'),
(0501, 'Kullanım Şekli', 'Günde kaç kez, hangi bölgede vb.'),

-- *** Makyaj (0502)
(0502, 'Renk / Ton', NULL),
(0502, 'Yapı', 'Mat, parlak, saten vb.'),
(0502, 'Cilt Tipi', 'Ten makyajı için'),
(0502, 'Hacim / Gramaj', NULL),

-- *** Parfüm ve Deodorant (0503)
(0503, 'Hacim (ml)', NULL),
(0503, 'Koku / Nota Bilgisi', 'Çiçeksi, odunsu, baharatlı vb.'),
(0503, 'Kalıcılık', 'EDT, EDP vb.'),

-- *** Saç Bakımı (0504)
(0504, 'Saç Tipi', 'Kuru, yağlı, normal, boyalı vb.'),
(0504, 'Renk', 'Saç boyası için'),
(0504, 'İçerik', 'Sülfatsız, paraben içermiyor vb.'),
(0504, 'Kullanım Şekli', NULL),

-- *** *** Kitap & Kırtasite (06)
-- *** Hobi (0601)
(0601, 'Teknik Özellikler', NULL),
(0601, 'Malzeme', NULL),
(0601, 'Boyut', NULL),
(0601, 'Ağırlık', NULL),
(0601, 'Yaş Aralığı', NULL),

-- *** Kırtasiye & Ofis (0602)
(0602, 'Parça / Sayfa Sayısı', NULL),
(0602, 'Malzeme', NULL),
(0602, 'Kullanım Amacı', 'Ofis, okul vb.'),

-- *** Kitap (0603)
(0603, 'Yazar / Yayınevi', NULL),
(0603, 'Basım Dili', NULL),
(0603, 'Sayfa Sayısı', NULL),
(0603, 'Kapak Türü', 'Ciltli, karton kapak vb.'),
(0603, 'E-Kitap Olma Durumu', 'Varsa'),

-- *** *** Elektronik (07)
-- *** Beyaz Eşya (0701)
(0701, 'Enerji Sınıfı', 'A+, A++ vb.'),
(0701, 'Kapasite', 'Bulaşık için set sayısı, çamaşır için kg vb.'),
(0701, 'Boyutlar / Ölçüler', NULL),
(0701, 'Ek Özellikler', 'Hızlı yıkama, buhar fonksiyonu vb.'),

-- *** Bilgisayar & Tablet (0702)
(0702, 'İşlemci', NULL),
(0702, 'RAM', NULL),
(0702, 'Depolama', NULL),
(0702, 'Ekran Boyutu', NULL),
(0702, 'Çözünürlük', NULL),
(0702, 'İşletim Sistemi', NULL),
(0702, 'Grafik Kartı', NULL),
(0702, 'Portlar / Bağlantılar', 'USB, HDMI vb.'),

-- *** Elektronik Aksesuarlar (0703)
(0703, 'Uyumluluk', 'Hangi marka veya modelle uyumlu?'),
(0703, 'Bağlantı Tipi', 'Kablolu, Bluetooth vb.'),
(0703, 'Özellikler', 'Hızlı şarj desteği, koruma seviyesi vb.'),

-- *** Foto & Aksesuar (0704)
(0704, 'Çözünürlük', 'MP değeri, video çözünürlüğü vb.'),
(0704, 'Lens / Zoom', 'Optik, dijital vb.'),
(0704, 'Bağlantı Özellikleri', 'Wi-Fi, Bluetooth vb.'),

-- *** Giyilebilir Teknoloji & Kulaklıklar (0705)
(0705, 'Batarya Süresi', NULL),
(0705, 'Su Geçirmezlik Durumu', NULL),
(0705, 'Uyumluluk', 'iOS, Android vb.'),

-- *** Kişisel Bakım Aletleri (0706)
(0706, 'Güç (Watt)', NULL),
(0706, 'Isı Ayarı / Hız Kademesi', NULL),
(0706, 'Ek Aksesuarlar', 'Tarak başlıkları vb.'),

-- *** Küçük Ev Aletleri (0707)
(0707, 'Güç (Watt)', NULL),
(0707, 'Kapasite', 'Su haznesi, toz haznesi vb.'),
(0707, 'Fonksiyonlar', 'Buhar, sıcak tutma, programlanabilir vb.'),

-- *** Oyunculara Özel (0708)
(0708, 'İşlemci', NULL),
(0708, 'Ekran Kartı', NULL),
(0708, 'Konsol Versiyonu', 'PlayStation 4, 5, Xbox Series S/X vb.'),
(0708, 'Oyun Türü', 'FPS, RPG, spor vb.'),
(0708, 'Bağlantı', NULL),
(0708, 'Depolama', NULL),

-- *** Telefon (0709)
(0709, 'Depolama', NULL),
(0709, 'RAM', NULL),
(0709, 'Ekran Boyutu / Çözünürlük', NULL),
(0709, 'Kamera Özellikleri', NULL),
(0709, 'Batarya Kapasitesi', NULL),
(0709, 'SIM Kart Sayısı', NULL),

-- *** TV & Görüntü ve Ses Sistemleri (0710)
(0710, 'Ekran Boyutu (inch / çözünürlük)', 'HD, FHD, 4K vb.'),
(0710, 'Smart TV Özelliği', 'Var / Yok'),
(0710, 'Bağlantılar', 'HDMI, USB, Bluetooth vb.'),
(0710, 'Ses Sistemi Özellikleri', 'Hoparlör gücü, Dolby vb.'),

-- *** *** Saat & Aksesuar (08)
-- *** Çocuk Aksesuar (0801)
-- Güneş Gözlüğü (080101)
(080101, 'UV Koruma', NULL),
(080101, 'Çerçeve Malzemesi', NULL),
(080101, 'Yaş Aralığı', NULL),

-- Şapka (080102)
(080102, 'Beden', NULL),
(080102, 'Malzeme', NULL),
(080102, 'Ayarlanabilirlik', NULL),

-- *** Elektronik Aksesuar (0802)
-- Akıllı Bileklik (080201)
(080201, 'Uyumluluk', 'Android / iOS vb.'),
(080201, 'Batarya Süresi', NULL),
(080201, 'Su Geçirmezlik', NULL),

-- Akıllı Saat (080202)
(080202, 'Uyumluluk', 'Android / iOS vb.'),
(080202, 'Batarya Süresi', NULL),
(080202, 'Su Geçirmezlik', NULL),

-- Telefon Kılıfı (080203)
(080203, 'Uyumlu Model', NULL),
(080203, 'Malzeme', NULL),
(080203, 'Koruma Derecesi', NULL),

-- *** Erkek Aksesuar (0803)
-- Bileklik (080301)
(080301, 'Malzeme', 'Deri, çelik, gümüş vb.'),
(080301, 'Boy / Ayarlanabilirlik', NULL),

-- Cüzdan ve Kartlık (080302)
(080302, 'Bölme Sayısı', NULL),
(080302, 'Malzeme', NULL),
(080302, 'Boyut', NULL),

-- Güneş Gözlüğü (080303)
(080303, 'UV Koruma', NULL),
(080303, 'Cam Tipi', 'Polarize vb.'),
(080303, 'Çerçeve Malzemesi', NULL),

-- Kemer (080304)
(080304, 'Malzeme', NULL),
(080304, 'Beden', NULL),
(080304, 'Tokası', NULL),

-- Saat (080305)
(080305, 'Kasa Çapı', NULL),
(080305, 'Kordon Malzemesi', NULL),
(080305, 'Su Geçirmezlik', NULL),
(080305, 'Makine Tipi', NULL),

-- Valiz (080306)
(080306, 'Boy', 'Kabin / Orta / Büyük vb.'),
(080306, 'Tekerlek Sayısı', NULL),
(080306, 'Malzeme', NULL),

-- *** Kadın Aksesuar (0804)
-- Cüzdan (080401)
(080401, 'Bölme / Kartlık Sayısı', NULL),
(080401, 'Malzeme', NULL),
(080401, 'Boyut', NULL),

-- Güneş Gözlüğü (080402)
(080402, 'UV Koruma', NULL),
(080402, 'Cam Tipi', NULL),
(080402, 'Çerçeve Malzemesi', NULL),

-- Saat (080403)
(080403, 'Kasa Çapı', NULL),
(080403, 'Kordon Malzemesi', NULL),
(080403, 'Su Geçirmezlik', NULL),

-- Kemer (080404)
(080404, 'Malzeme', NULL),
(080404, 'Beden / Uzunluk', NULL),

-- Şal & Fular (080405)
(080405, 'Boyutlar / Ölcüler', NULL),
(080405, 'Kumaş', 'Pamuk, ipek vb.'),

-- Şapka (080406)
(080406, 'Beden', NULL),
(080406, 'Malzeme', NULL),

-- Takı (080407)
(080407, 'Tür', 'Bileklik, küpe, kolye vb.'),
(080407, 'Malzeme', NULL),
(080407, 'Taş', NULL),

-- *** Takı & Mücevher (0805)
(0805, 'Ayar', '14K, 18K vb.'),
(0805, 'Gram', NULL),
(0805, 'Renk', 'Sarı, beyaz altın vb.'),
(0805, 'Malzeme', 'Altın, gümüş, çelik vb.'),
(0805, 'Taş', 'Pırlanta, swarovski vb.'),
(0805, 'Ölçü / Boyut', NULL),

-- *** *** Spor & Outdoor (09)
-- *** Bisiklet (0901)
(0901, 'Bisiklet Türü', 'Dağ, şehir vb.'),
(0901, 'Jant Boyu', 'inç'),
(0901, 'Ölçü', '26, 28 vb.'),
(0901, 'Vites Sayısı', NULL),
(0901, 'Malzeme', 'Çelik, alüminyum, karbon vb.'),

-- *** Fitness Kondisyon (0902)
(0902, 'Ağırlık / Kapasite', NULL),
(0902, 'Malzeme', 'Döküm, plastik kaplama vb.'),
(0902, 'Motor gücü', NULL),
(0902, 'Hız aralığı', NULL),
(0902, 'Eğim', NULL),

-- *** Spor Ayakkabı (0903)
(0903, 'Numara', NULL),
(0903, 'Kullanım Alanı', 'Koşu, basketbol, futbol, yürüyüş vb.'),
(0903, 'Taban Teknolojisi', 'Hava taban, jel taban vb.'),
(0903, 'Malzeme', 'Tekstil, deri vb.'),

-- *** Spor Giyim (0904)
(0904, 'Beden', NULL),
(0904, 'Malzeme', 'Pamuk, polyester, elastan vb.'),
(0904, 'Kalıp', 'Regular fit, slim fit vb.'),
(0904, 'Mevsim / Kullanım Alanı', 'Salon, dış mekan vb.'),

-- *** Spor Malzemeleri (0905)
(0905, 'Kapasite', 'Çadır için kişi sayısı vb.'),
(0905, 'Malzeme', NULL),
(0905, 'Ek Özellikler', 'Su geçirmezlik, izolasyon vb.'),

-- *** Sporcu Besinleri (0906)
(0906, 'Gramaj / Hacim', NULL),
(0906, 'Aroma', 'Çikolata, vanilya vb.'),
(0906, 'İçerik', 'Protein yüzdesi, BCAA, kreatin vb.'),
(0906, 'Son Kullanma Tarihi', NULL),

-- *** Top (0907)
(0907, 'Boyut Numarası', '5, 7 vb.'),
(0907, 'Malzeme', 'Deri, sentetik, kauçuk vb.'),
(0907, 'Ağırlık', NULL),

-- *** *** Süpermarket (10)
-- *** Bebek Bakımı (1001)
-- Alıştırma Bardağı (100101)
(100101, 'Kapasite', 'ml'),
(100101, 'Malzeme', 'Plastik, silikon uç, çelik vb.'),
(100101, 'Isı Dayanımı', 'Sıcak / soğuk'),
(100101, 'Sızdırmazlık Özelliği', NULL),
(100101, 'Yaş Aralığı', '6 ay+, 12 ay+ vb.'),

-- Bebek Bakımı (100102)
(100102, 'Hedef Yaş Aralığı', '0-3 ay, 3-6 ay, 6-12 ay vb.'),
(100102, 'Ürün Tipi', 'Pişik kremi, vücut losyonu, bebek yağı vb.'),
(100102, 'Cilt Tipi', 'Hassas, normal vb.'),
(100102, 'Kullanım Şekli / Talimatları', NULL),
(100102, 'İçerik / Formül', 'Paraben içermiyor mu, organik mi vb.'),

-- Bebek Banyo (100103)
(100103, 'Ürün Türü', 'Bebek şampuanı, bebek sabunu, banyo seti vb.'),
(100103, 'Hedef Yaş Aralığı', NULL),
(100103, 'Cilt Tipi', 'Hassas, normal vb.'),
(100103, 'Koku / Parfüm Durumu', 'Parfümlü, parfümsüz'),
(100103, 'Dermatolojik Test', 'Test edilmiş mi, hipoalerjenik mi?'),

-- Bebek Bezi (100104)
(100104, 'Beden / Numara', '1,2,3,4,5 vb.'),
(100104, 'Kilo Aralığı', '2-5 kg, 4-9 kg vb.'),
(100104, 'Paket İçi Adet', NULL),
(100104, 'Emicilik / Ek Özellikler', 'Ekstra kuruluk, sızdırmaz bariyer vb.'),
(100104, 'Cilt Dostu Özellikler', 'Parfümsüz, hipoalerjenik vb.'),

-- Bebek Ek Besin (100105)
(100105, 'Yaş Aralığı', NULL),
(100105, 'Ürün Türü', 'Sebze püresi, meyve püresi, yoğurt vb.'),
(100105, 'İçindekiler', 'Organik, ilave şeker vb.'),
(100105, 'Gramaj', NULL),
(100105, 'Son Kullanma Tarihi', NULL),

-- Bebek Maması (100106)
(100106, 'Yaş Aralığı', '0-6 ay, 6-12 ay, 1 yaş+ vb.'),
(100106, 'Mama Tipi', 'Devam sütü, tahıllı mama, özel mama vb.'),
(100106, 'Gramaj / Paket Boyutu', NULL),
(100106, 'İçerik / Formülasyon', 'Glütensiz, laktozsuz, organik vb.'),
(100106, 'Son Kullanma Tarihi', NULL),

-- Beslenme Aksesuarı (100107)
(100107, 'Ürün Tipi', 'Mama kaşığı, mama tabağı, suluk vb.'),
(100107, 'Malzeme', 'Silikon, plastik, paslanmaz çelik vb.'),
(100107, 'Yaş Aralığı', NULL),
(100107, 'Sterilizasyon', 'Bulaşık makinesinde yıkanabilir mi vb.'),

-- Bebek Temizlik (100108)
(100108, 'Ürün Türü', 'Islak mendil, temizlik spreyi, şampuan vb.'),
(100108, 'Koku / Parfüm', 'Var / Yok'),
(100108, 'Cilt Dostu Özellikler', 'Hipoalerjenik, alkol içermez vb.'),

-- Biberon ve Emzik (100109)
(100109, 'Biberon Kapasitesi', 'ml'),
(100109, 'Emzik Ucu Malzemesi', 'Silikon, kauçuk vb.'),
(100109, 'Akış Hızı', 'Yavaş, orta, hızlı'),
(100109, 'BPA İçermez Özelliği', NULL),

-- *** Ev & Temizlik (1002)
(1002, 'Hacim / Gramaj', NULL),
(1002, 'Koku', 'Lavanta, limon vb.'),
(1002, 'Malzeme', NULL),
(1002, 'Adet', NULL),

-- *** Gıda (1003)
(1003, 'Gramaj / Ağırlık', NULL),
(1003, 'İçerik', 'Organik, katkısız vb.'),
(1003, 'Son Kullanma Tarihi', NULL),
(1003, 'Saklanma Koşulları', NULL),

-- *** Kişisel Bakım (1004)
(1004, 'Hacim / Gramaj', NULL),
(1004, 'Cilt / Saç Tipi', NULL),
(1004, 'İçerik', 'Alkol, paraben vb.'),
(1004, 'Koku', NULL),

-- *** Pet Shop (1005)
(1005, 'Hayvan Türü', NULL),
(1005, 'Gramaj / Paket Boyutu', NULL),
(1005, 'İçerik', 'Mama için protein oranı, tahılsız vb.'),
(1005, 'Son Kullanma Tarihi', NULL),

-- *** Sağlık & Spor (1006)
(1006, 'Hacim / Gramaj', NULL),
(1006, 'İçerik', 'Vitamin türü, mineral, protein vb.'),
(1006, 'Kullanım Talimatı', NULL),
(1006, 'Son Kullanma Tarihi', NULL);