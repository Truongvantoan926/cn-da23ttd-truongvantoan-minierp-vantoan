INSERT INTO categories (name)
SELECT category_seed.name
FROM (
    SELECT 'Điện thoại thông minh' AS name
    UNION ALL SELECT 'Laptop cao cấp'
    UNION ALL SELECT 'Máy tính bảng'
    UNION ALL SELECT 'Đồng hồ thông minh'
    UNION ALL SELECT 'Tai nghe & Âm thanh'
    UNION ALL SELECT 'Phụ kiện sạc cáp'
    UNION ALL SELECT 'Thiết bị nhà thông minh'
    UNION ALL SELECT 'Màn hình & Linh kiện'
) AS category_seed
WHERE NOT EXISTS (
    SELECT 1
    FROM categories AS existing_category
    WHERE existing_category.name = category_seed.name
);

INSERT IGNORE INTO products (
    sku,
    name,
    category_id,
    unit,
    cost_price,
    sale_price,
    stock_qty,
    min_stock,
    image_1,
    image_2,
    image_3,
    image_4
)
SELECT
    product_seed.sku,
    product_seed.name,
    category_lookup.id,
    product_seed.unit,
    product_seed.cost_price,
    product_seed.sale_price,
    product_seed.stock_qty,
    product_seed.min_stock,
    product_seed.image_1,
    product_seed.image_2,
    product_seed.image_3,
    product_seed.image_4
FROM (
    SELECT 'Điện thoại thông minh' AS category_name, 'DT-IP15PRM' AS sku, 'iPhone 15 Pro Max 256GB' AS name, 'Chiếc' AS unit, 28000000.00 AS cost_price, 32000000.00 AS sale_price, 23 AS stock_qty, 5 AS min_stock, 'uploads/products/DT-IP15PRM_commons_1.jpg' AS image_1, 'uploads/products/DT-IP15PRM_commons_2.jpg' AS image_2, 'uploads/products/DT-IP15PRM_3.svg' AS image_3, 'uploads/products/DT-IP15PRM_4.svg' AS image_4
    UNION ALL SELECT 'Điện thoại thông minh', 'DT-SS24ULT', 'Samsung Galaxy S24 Ultra 512GB', 'Chiếc', 26000000.00, 30500000.00, 7, 3, 'uploads/products/DT-SS24ULT_1.svg', 'uploads/products/DT-SS24ULT_2.svg', 'uploads/products/DT-SS24ULT_3.svg', 'uploads/products/DT-SS24ULT_4.svg'
    UNION ALL SELECT 'Điện thoại thông minh', 'DT-IP14REG', 'iPhone 14 128GB Chính Hãng VN/A', 'Chiếc', 17000000.00, 19990000.00, 14, 5, 'uploads/products/DT-IP14REG_1.svg', 'uploads/products/DT-IP14REG_2.svg', 'uploads/products/DT-IP14REG_3.svg', 'uploads/products/DT-IP14REG_4.svg'
    UNION ALL SELECT 'Điện thoại thông minh', 'DT-SSZFOLD6', 'Samsung Galaxy Z Fold6 5G', 'Chiếc', 34000000.00, 39990000.00, 4, 2, 'uploads/products/DT-SSZFOLD6_1.svg', 'uploads/products/DT-SSZFOLD6_2.svg', 'uploads/products/DT-SSZFOLD6_3.svg', 'uploads/products/DT-SSZFOLD6_4.svg'
    UNION ALL SELECT 'Điện thoại thông minh', 'PH-APL-IP16PRO-128', 'Apple iPhone 16 Pro 128GB', 'cái', 22500000.00, 25990000.00, 6, 2, 'uploads/products/PH-APL-IP16PRO-128_1.svg', 'uploads/products/PH-APL-IP16PRO-128_2.svg', 'uploads/products/PH-APL-IP16PRO-128_3.svg', 'uploads/products/PH-APL-IP16PRO-128_4.svg'
    UNION ALL SELECT 'Điện thoại thông minh', 'PH-SAM-S25U-512', 'Samsung Galaxy S25 Ultra 512GB', 'cái', 27000000.00, 30990000.00, 6, 2, 'uploads/products/PH-SAM-S25U-512_commons_1.jpg', 'uploads/products/PH-SAM-S25U-512_commons_2.jpg', 'uploads/products/PH-SAM-S25U-512_commons_3.jpg', 'uploads/products/PH-SAM-S25U-512_commons_4.jpg'
    UNION ALL SELECT 'Điện thoại thông minh', 'PH-XIA-14U-512', 'Xiaomi 14 Ultra 512GB', 'cái', 21500000.00, 24990000.00, 5, 2, 'uploads/products/PH-XIA-14U-512_commons_1.jpg', 'uploads/products/PH-XIA-14U-512_commons_2.jpg', 'uploads/products/PH-XIA-14U-512_3.svg', 'uploads/products/PH-XIA-14U-512_4.svg'
    UNION ALL SELECT 'Laptop cao cấp', 'LT-MACM3', 'MacBook Air M3 2024 13-inch', 'Chiếc', 24000000.00, 27990000.00, 55, 5, 'uploads/products/LT-MACM3_1.svg', 'uploads/products/LT-MACM3_2.svg', 'uploads/products/LT-MACM3_3.svg', 'uploads/products/LT-MACM3_4.svg'
    UNION ALL SELECT 'Laptop cao cấp', 'LT-DELLXPS', 'Dell XPS 15 9530 Core i7', 'Chiếc', 35000000.00, 42000000.00, 11, 2, 'uploads/products/LT-DELLXPS_1.svg', 'uploads/products/LT-DELLXPS_2.svg', 'uploads/products/LT-DELLXPS_3.svg', 'uploads/products/LT-DELLXPS_4.svg'
    UNION ALL SELECT 'Laptop cao cấp', 'LT-ASUSROG', 'Laptop Gaming ASUS ROG Strix G16', 'Chiếc', 32000000.00, 37500000.00, 22, 3, 'uploads/products/LT-ASUSROG_commons_1.jpg', 'uploads/products/LT-ASUSROG_commons_2.jpg', 'uploads/products/LT-ASUSROG_commons_3.jpg', 'uploads/products/LT-ASUSROG_4.svg'
    UNION ALL SELECT 'Laptop cao cấp', 'LP-APL-AIRM4-13-256', 'MacBook Air 13 inch M4 256GB', 'cái', 26900000.00, 30990000.00, 6, 2, 'uploads/products/LP-APL-AIRM4-13-256_commons_1.jpg', 'uploads/products/LP-APL-AIRM4-13-256_commons_2.jpg', 'uploads/products/LP-APL-AIRM4-13-256_3.svg', 'uploads/products/LP-APL-AIRM4-13-256_4.svg'
    UNION ALL SELECT 'Laptop cao cấp', 'LP-APL-PRO14-M4P', 'MacBook Pro 14 inch M4 Pro 24GB 512GB', 'cái', 52900000.00, 60990000.00, 3, 2, 'uploads/products/LP-APL-PRO14-M4P_commons_1.jpg', 'uploads/products/LP-APL-PRO14-M4P_2.svg', 'uploads/products/LP-APL-PRO14-M4P_3.svg', 'uploads/products/LP-APL-PRO14-M4P_4.svg'
    UNION ALL SELECT 'Laptop cao cấp', 'LP-LEN-X1C-G12', 'Lenovo ThinkPad X1 Carbon Gen 12 32GB 1TB', 'cái', 47900000.00, 54990000.00, 2, 2, 'uploads/products/LP-LEN-X1C-G12_1.svg', 'uploads/products/LP-LEN-X1C-G12_2.svg', 'uploads/products/LP-LEN-X1C-G12_3.svg', 'uploads/products/LP-LEN-X1C-G12_4.svg'
    UNION ALL SELECT 'Máy tính bảng', 'TB-IPADPRO', 'iPad Pro M4 11-inch WiFi 256GB', 'Chiếc', 25000000.00, 29490000.00, 10, 4, 'uploads/products/TB-IPADPRO_1.svg', 'uploads/products/TB-IPADPRO_2.svg', 'uploads/products/TB-IPADPRO_3.svg', 'uploads/products/TB-IPADPRO_4.svg'
    UNION ALL SELECT 'Máy tính bảng', 'TB-APL-AIR6M2-11', 'Apple iPad Air 6 M2 11 inch 128GB', 'cái', 15900000.00, 18490000.00, 6, 2, 'uploads/products/TB-APL-AIR6M2-11_1.svg', 'uploads/products/TB-APL-AIR6M2-11_2.svg', 'uploads/products/TB-APL-AIR6M2-11_3.svg', 'uploads/products/TB-APL-AIR6M2-11_4.svg'
    UNION ALL SELECT 'Máy tính bảng', 'TB-APL-PROM4-11', 'Apple iPad Pro M4 11 inch 256GB', 'cái', 26900000.00, 30990000.00, 4, 2, 'uploads/products/TB-APL-PROM4-11_1.svg', 'uploads/products/TB-APL-PROM4-11_2.svg', 'uploads/products/TB-APL-PROM4-11_3.svg', 'uploads/products/TB-APL-PROM4-11_4.svg'
    UNION ALL SELECT 'Máy tính bảng', 'TB-SAM-TABS10U-512', 'Samsung Galaxy Tab S10 Ultra 512GB', 'cái', 26900000.00, 30990000.00, 3, 2, 'uploads/products/TB-SAM-TABS10U-512_1.svg', 'uploads/products/TB-SAM-TABS10U-512_2.svg', 'uploads/products/TB-SAM-TABS10U-512_3.svg', 'uploads/products/TB-SAM-TABS10U-512_4.svg'
    UNION ALL SELECT 'Máy tính bảng', 'TB-XIA-PAD6SP-512', 'Xiaomi Pad 6S Pro 12.4 inch 512GB', 'cái', 12900000.00, 14990000.00, 5, 2, 'uploads/products/TB-XIA-PAD6SP-512_1.svg', 'uploads/products/TB-XIA-PAD6SP-512_2.svg', 'uploads/products/TB-XIA-PAD6SP-512_3.svg', 'uploads/products/TB-XIA-PAD6SP-512_4.svg'
    UNION ALL SELECT 'Máy tính bảng', 'TB-HUA-MATEPADP132', 'Huawei MatePad Pro 13.2 inch 512GB', 'cái', 22900000.00, 26490000.00, 3, 2, 'uploads/products/TB-HUA-MATEPADP132_1.svg', 'uploads/products/TB-HUA-MATEPADP132_2.svg', 'uploads/products/TB-HUA-MATEPADP132_3.svg', 'uploads/products/TB-HUA-MATEPADP132_4.svg'
    UNION ALL SELECT 'Đồng hồ thông minh', 'SW-GALAXYW6', 'Samsung Galaxy Watch6 Classic 47mm', 'Chiếc', 6500000.00, 8490000.00, 12, 5, 'uploads/products/SW-GALAXYW6_commons_1.jpg', 'uploads/products/SW-GALAXYW6_2.svg', 'uploads/products/SW-GALAXYW6_3.svg', 'uploads/products/SW-GALAXYW6_4.svg'
    UNION ALL SELECT 'Đồng hồ thông minh', 'SW-APL-S10-42', 'Apple Watch Series 10 GPS 42mm', 'cái', 9990000.00, 11490000.00, 6, 2, 'uploads/products/SW-APL-S10-42_commons_1.png', 'uploads/products/SW-APL-S10-42_commons_2.jpg', 'uploads/products/SW-APL-S10-42_commons_3.jpg', 'uploads/products/SW-APL-S10-42_commons_4.jpg'
    UNION ALL SELECT 'Đồng hồ thông minh', 'SW-APL-U3-49', 'Apple Watch Ultra 3 GPS Cellular 49mm', 'cái', 22900000.00, 26490000.00, 3, 2, 'uploads/products/SW-APL-U3-49_commons_1.png', 'uploads/products/SW-APL-U3-49_2.svg', 'uploads/products/SW-APL-U3-49_3.svg', 'uploads/products/SW-APL-U3-49_4.svg'
    UNION ALL SELECT 'Đồng hồ thông minh', 'SW-SAM-W7-44', 'Samsung Galaxy Watch 7 44mm', 'cái', 5590000.00, 6490000.00, 6, 2, 'uploads/products/SW-SAM-W7-44_1.svg', 'uploads/products/SW-SAM-W7-44_2.svg', 'uploads/products/SW-SAM-W7-44_3.svg', 'uploads/products/SW-SAM-W7-44_4.svg'
    UNION ALL SELECT 'Đồng hồ thông minh', 'SW-SAM-WULTRA', 'Samsung Galaxy Watch Ultra 47mm', 'cái', 11900000.00, 13990000.00, 4, 2, 'uploads/products/SW-SAM-WULTRA_commons_1.jpg', 'uploads/products/SW-SAM-WULTRA_commons_2.jpg', 'uploads/products/SW-SAM-WULTRA_commons_3.jpg', 'uploads/products/SW-SAM-WULTRA_commons_4.jpg'
    UNION ALL SELECT 'Đồng hồ thông minh', 'SW-GAR-FENIX8-47', 'Garmin Fenix 8 AMOLED 47mm', 'cái', 23900000.00, 27490000.00, 3, 2, 'uploads/products/SW-GAR-FENIX8-47_1.svg', 'uploads/products/SW-GAR-FENIX8-47_2.svg', 'uploads/products/SW-GAR-FENIX8-47_3.svg', 'uploads/products/SW-GAR-FENIX8-47_4.svg'
    UNION ALL SELECT 'Tai nghe & Âm thanh', 'PK-APRO2', 'Tai nghe AirPods Pro 2 MagSafe', 'Chiếc', 4500000.00, 5800000.00, 20, 10, 'uploads/products/PK-APRO2_1.svg', 'uploads/products/PK-APRO2_2.svg', 'uploads/products/PK-APRO2_3.svg', 'uploads/products/PK-APRO2_4.svg'
    UNION ALL SELECT 'Tai nghe & Âm thanh', 'AU-APL-AIRP4ANC', 'Apple AirPods 4 chống ồn chủ động ANC', 'cái', 4590000.00, 5290000.00, 10, 2, 'uploads/products/AU-APL-AIRP4ANC_1.svg', 'uploads/products/AU-APL-AIRP4ANC_2.svg', 'uploads/products/AU-APL-AIRP4ANC_3.svg', 'uploads/products/AU-APL-AIRP4ANC_4.svg'
    UNION ALL SELECT 'Tai nghe & Âm thanh', 'AU-APL-AIRMAX-USBC', 'Apple AirPods Max USB-C', 'cái', 11900000.00, 13990000.00, 4, 2, 'uploads/products/AU-APL-AIRMAX-USBC_commons_1.jpg', 'uploads/products/AU-APL-AIRMAX-USBC_commons_2.jpg', 'uploads/products/AU-APL-AIRMAX-USBC_3.svg', 'uploads/products/AU-APL-AIRMAX-USBC_4.svg'
    UNION ALL SELECT 'Tai nghe & Âm thanh', 'AU-SONY-WHXM5', 'Sony WH-1000XM5', 'cái', 6990000.00, 8190000.00, 5, 2, 'uploads/products/AU-SONY-WHXM5_1.svg', 'uploads/products/AU-SONY-WHXM5_2.svg', 'uploads/products/AU-SONY-WHXM5_3.svg', 'uploads/products/AU-SONY-WHXM5_4.svg'
    UNION ALL SELECT 'Tai nghe & Âm thanh', 'AU-JBL-BOOMBOX3', 'Loa Bluetooth JBL Boombox 3', 'cái', 8990000.00, 10490000.00, 3, 2, 'uploads/products/AU-JBL-BOOMBOX3_commons_1.jpg', 'uploads/products/AU-JBL-BOOMBOX3_2.svg', 'uploads/products/AU-JBL-BOOMBOX3_3.svg', 'uploads/products/AU-JBL-BOOMBOX3_4.svg'
    UNION ALL SELECT 'Tai nghe & Âm thanh', 'AU-SAM-BUDS3PRO', 'Samsung Galaxy Buds3 Pro', 'cái', 3990000.00, 4690000.00, 6, 2, 'uploads/products/AU-SAM-BUDS3PRO_1.svg', 'uploads/products/AU-SAM-BUDS3PRO_2.svg', 'uploads/products/AU-SAM-BUDS3PRO_3.svg', 'uploads/products/AU-SAM-BUDS3PRO_4.svg'
    UNION ALL SELECT 'Phụ kiện sạc cáp', 'PK-UGREEN100W', 'Củ sạc nhanh Ugreen GaN 100W', 'Chiếc', 850000.00, 1290000.00, 35, 15, 'uploads/products/PK-UGREEN100W_1.svg', 'uploads/products/PK-UGREEN100W_2.svg', 'uploads/products/PK-UGREEN100W_3.svg', 'uploads/products/PK-UGREEN100W_4.svg'
    UNION ALL SELECT 'Phụ kiện sạc cáp', 'PK-ANKERMAG', 'Sạc dự phòng Anker MagGo 10000mAh', 'Chiếc', 1100000.00, 1690000.00, 80, 12, 'uploads/products/PK-ANKERMAG_1.svg', 'uploads/products/PK-ANKERMAG_2.svg', 'uploads/products/PK-ANKERMAG_3.svg', 'uploads/products/PK-ANKERMAG_4.svg'
    UNION ALL SELECT 'Phụ kiện sạc cáp', 'AC-APL-20W', 'Củ sạc Apple USB-C 20W', 'cái', 390000.00, 490000.00, 30, 2, 'uploads/products/AC-APL-20W_commons_1.jpg', 'uploads/products/AC-APL-20W_commons_2.jpg', 'uploads/products/AC-APL-20W_commons_3.jpg', 'uploads/products/AC-APL-20W_commons_4.jpg'
    UNION ALL SELECT 'Phụ kiện sạc cáp', 'AC-ANK-NANO2-65', 'Củ sạc Anker Nano II 65W GaN', 'cái', 990000.00, 1190000.00, 12, 2, 'uploads/products/AC-ANK-NANO2-65_1.svg', 'uploads/products/AC-ANK-NANO2-65_2.svg', 'uploads/products/AC-ANK-NANO2-65_3.svg', 'uploads/products/AC-ANK-NANO2-65_4.svg'
    UNION ALL SELECT 'Phụ kiện sạc cáp', 'AC-ANK-737-24K', 'Pin dự phòng Anker 737 24000mAh 140W', 'cái', 2990000.00, 3590000.00, 8, 2, 'uploads/products/AC-ANK-737-24K_1.svg', 'uploads/products/AC-ANK-737-24K_2.svg', 'uploads/products/AC-ANK-737-24K_3.svg', 'uploads/products/AC-ANK-737-24K_4.svg'
    UNION ALL SELECT 'Thiết bị nhà thông minh', 'SM-XAOMIBS', 'Robot hút bụi Xiaomi Robot Vacuum X10', 'Chiếc', 7500000.00, 9990000.00, 5, 3, 'uploads/products/SM-XAOMIBS_1.svg', 'uploads/products/SM-XAOMIBS_2.svg', 'uploads/products/SM-XAOMIBS_3.svg', 'uploads/products/SM-XAOMIBS_4.svg'
    UNION ALL SELECT 'Thiết bị nhà thông minh', 'HM-RBK-S8MAXV', 'Robot hút bụi Roborock S8 MaxV Ultra', 'cái', 24900000.00, 28990000.00, 3, 2, 'uploads/products/HM-RBK-S8MAXV_1.svg', 'uploads/products/HM-RBK-S8MAXV_2.svg', 'uploads/products/HM-RBK-S8MAXV_3.svg', 'uploads/products/HM-RBK-S8MAXV_4.svg'
    UNION ALL SELECT 'Thiết bị nhà thông minh', 'HM-XIA-X20PLUS', 'Robot hút bụi Xiaomi Vacuum X20+', 'cái', 9990000.00, 11990000.00, 5, 2, 'uploads/products/HM-XIA-X20PLUS_1.svg', 'uploads/products/HM-XIA-X20PLUS_2.svg', 'uploads/products/HM-XIA-X20PLUS_3.svg', 'uploads/products/HM-XIA-X20PLUS_4.svg'
    UNION ALL SELECT 'Thiết bị nhà thông minh', 'HM-EZV-H8C', 'Camera ngoài trời Ezviz H8c', 'cái', 990000.00, 1190000.00, 10, 2, 'uploads/products/HM-EZV-H8C_1.svg', 'uploads/products/HM-EZV-H8C_2.svg', 'uploads/products/HM-EZV-H8C_3.svg', 'uploads/products/HM-EZV-H8C_4.svg'
    UNION ALL SELECT 'Thiết bị nhà thông minh', 'HM-AQA-U100', 'Khóa thông minh Aqara U100', 'cái', 3990000.00, 4790000.00, 4, 2, 'uploads/products/HM-AQA-U100_1.svg', 'uploads/products/HM-AQA-U100_2.svg', 'uploads/products/HM-AQA-U100_3.svg', 'uploads/products/HM-AQA-U100_4.svg'
    UNION ALL SELECT 'Màn hình & Linh kiện', 'MN-LGULTRAGEAR', 'Màn hình Gaming LG UltraGear 27 inch', 'Chiếc', 6000000.00, 7890000.00, 8, 4, 'uploads/products/MN-LGULTRAGEAR_1.svg', 'uploads/products/MN-LGULTRAGEAR_2.svg', 'uploads/products/MN-LGULTRAGEAR_3.svg', 'uploads/products/MN-LGULTRAGEAR_4.svg'
    UNION ALL SELECT 'Màn hình & Linh kiện', 'MN-DELLULTRA', 'Màn hình Dell UltraSharp 27 4K USB-C', 'Chiếc', 11000000.00, 13990000.00, 7, 3, 'uploads/products/MN-DELLULTRA_1.svg', 'uploads/products/MN-DELLULTRA_2.svg', 'uploads/products/MN-DELLULTRA_3.svg', 'uploads/products/MN-DELLULTRA_4.svg'
    UNION ALL SELECT 'Màn hình & Linh kiện', 'PC-DEL-U2723QE', 'Màn hình Dell UltraSharp U2723QE 27 inch 4K', 'cái', 10900000.00, 12990000.00, 4, 2, 'uploads/products/PC-DEL-U2723QE_1.svg', 'uploads/products/PC-DEL-U2723QE_2.svg', 'uploads/products/PC-DEL-U2723QE_3.svg', 'uploads/products/PC-DEL-U2723QE_4.svg'
    UNION ALL SELECT 'Màn hình & Linh kiện', 'PC-ASU-PA279CRV', 'Màn hình ASUS ProArt PA279CRV 27 inch 4K', 'cái', 13900000.00, 15990000.00, 3, 2, 'uploads/products/PC-ASU-PA279CRV_1.svg', 'uploads/products/PC-ASU-PA279CRV_2.svg', 'uploads/products/PC-ASU-PA279CRV_3.svg', 'uploads/products/PC-ASU-PA279CRV_4.svg'
    UNION ALL SELECT 'Màn hình & Linh kiện', 'PC-SAM-990PRO-1TB', 'SSD Samsung 990 PRO NVMe 1TB', 'cái', 2290000.00, 2790000.00, 8, 2, 'uploads/products/PC-SAM-990PRO-1TB_commons_1.png', 'uploads/products/PC-SAM-990PRO-1TB_commons_2.png', 'uploads/products/PC-SAM-990PRO-1TB_3.svg', 'uploads/products/PC-SAM-990PRO-1TB_4.svg'
) AS product_seed
INNER JOIN (
    SELECT name, MIN(id) AS id
    FROM categories
    GROUP BY name
) AS category_lookup
    ON category_lookup.name = product_seed.category_name;
