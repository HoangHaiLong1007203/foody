-- Tắt kiểm tra ràng buộc khóa ngoại để có thể xóa và tạo dữ liệu một cách linh hoạt
SET FOREIGN_KEY_CHECKS = 0;

-- Xóa dữ liệu cũ từ tất cả các bảng liên quan đến sản phẩm
TRUNCATE TABLE Cart;
TRUNCATE TABLE Wishlist;
TRUNCATE TABLE Reviews;
TRUNCATE TABLE Order_Items;
TRUNCATE TABLE Order_History;
TRUNCATE TABLE Orders;
TRUNCATE TABLE Product_Images;
TRUNCATE TABLE Product_Variants;
TRUNCATE TABLE Products;
TRUNCATE TABLE Categories;
TRUNCATE TABLE Brands;

-- Reset giá trị AUTO_INCREMENT cho các bảng chính
ALTER TABLE Categories AUTO_INCREMENT = 1;
ALTER TABLE Brands AUTO_INCREMENT = 1;
ALTER TABLE Products AUTO_INCREMENT = 1;
ALTER TABLE Product_Variants AUTO_INCREMENT = 1;
ALTER TABLE Product_Images AUTO_INCREMENT = 1;

-- Bật lại kiểm tra ràng buộc khóa ngoại
SET FOREIGN_KEY_CHECKS = 1;

-- Cập nhật role cho admin
UPDATE Users SET 
    first_name = 'Admin',
    last_name = 'Wistron',
    email = 'admin@wistron.com'
WHERE username = 'admin';

-- Thêm dữ liệu cho Brands
INSERT INTO Brands (name, slug, description, status) VALUES 
('Wistron', 'wistron', 'Wistron Corporation - Nhà sản xuất linh kiện máy tính và thiết bị điện tử hàng đầu', 'active'),
('Intel', 'intel', 'Intel Corporation - Nhà sản xuất chip và bộ vi xử lý hàng đầu thế giới', 'active'),
('AMD', 'amd', 'Advanced Micro Devices - Nhà sản xuất CPU và GPU cao cấp', 'active'),
('Samsung', 'samsung', 'Samsung Electronics - Nhà sản xuất linh kiện điện tử và bộ nhớ', 'active'),
('NVIDIA', 'nvidia', 'NVIDIA Corporation - Hãng sản xuất GPU hàng đầu', 'active'),
('Kingston', 'kingston', 'Kingston Technology - Nhà sản xuất thiết bị lưu trữ và RAM', 'active'),
('Western Digital', 'western-digital', 'Western Digital - Nhà sản xuất ổ cứng và thiết bị lưu trữ', 'active'),
('Corsair', 'corsair', 'Corsair - Nhà sản xuất phụ kiện gaming và linh kiện máy tính', 'active');

-- Thêm dữ liệu cho Categories chính (không có parent_id)
INSERT INTO Categories (name, slug, description, image_url, is_featured, status) VALUES 
('CPU - Bộ vi xử lý', 'cpu', 'Bộ vi xử lý máy tính từ Intel và AMD', 'cpu-category.jpg', 1, 'active'),
('Mainboard - Bo mạch chủ', 'mainboard', 'Bo mạch chủ cho máy tính để bàn và server', 'mainboard-category.jpg', 1, 'active'),
('RAM - Bộ nhớ', 'ram', 'Bộ nhớ RAM DDR4, DDR5 cho máy tính', 'ram-category.jpg', 1, 'active'),
('GPU - Card màn hình', 'gpu', 'Card đồ họa cho máy tính', 'gpu-category.jpg', 1, 'active'),
('SSD - Ổ cứng thể rắn', 'ssd', 'Ổ cứng thể rắn tốc độ cao', 'ssd-category.jpg', 1, 'active'),
('HDD - Ổ cứng', 'hdd', 'Ổ cứng truyền thống dung lượng lớn', 'hdd-category.jpg', 0, 'active'),
('PSU - Nguồn máy tính', 'psu', 'Nguồn máy tính hiệu suất cao', 'psu-category.jpg', 1, 'active'),
('Tản nhiệt', 'cooling', 'Hệ thống tản nhiệt cho CPU và case', 'cooling-category.jpg', 0, 'active'),
('Case máy tính', 'case', 'Vỏ case máy tính đa dạng kích thước', 'case-category.jpg', 0, 'active'),
('Linh kiện Server', 'server-parts', 'Linh kiện chuyên dụng cho máy chủ', 'server-category.jpg', 1, 'active');

-- Thêm danh mục con (SubCategories) sau khi các danh mục chính đã được tạo
INSERT INTO Categories (name, slug, description, parent_id, level, status) VALUES 
('CPU Intel', 'cpu-intel', 'Bộ vi xử lý Intel Core và Xeon', 1, 1, 'active'),
('CPU AMD', 'cpu-amd', 'Bộ vi xử lý AMD Ryzen và EPYC', 1, 1, 'active'),
('Mainboard Intel', 'mainboard-intel', 'Bo mạch chủ cho CPU Intel', 2, 1, 'active'),
('Mainboard AMD', 'mainboard-amd', 'Bo mạch chủ cho CPU AMD', 2, 1, 'active'),
('RAM DDR4', 'ram-ddr4', 'Bộ nhớ RAM chuẩn DDR4', 3, 1, 'active'),
('RAM DDR5', 'ram-ddr5', 'Bộ nhớ RAM chuẩn DDR5 mới nhất', 3, 1, 'active'),
('SSD NVMe', 'ssd-nvme', 'Ổ SSD chuẩn NVMe tốc độ cao', 5, 1, 'active'),
('SSD SATA', 'ssd-sata', 'Ổ SSD chuẩn SATA', 5, 1, 'active');

-- Thêm dữ liệu cho Products - CPU
INSERT INTO Products (category_id, brand_id, name, slug, sku, short_description, description, price, cost_price, stock, is_featured, is_new, status) VALUES
(11, 2, 'Intel Core i9-13900K', 'intel-core-i9-13900k', 'CPU-I9-13900K', 
'CPU Intel Core i9-13900K (24 nhân/32 luồng, 36MB Cache, tốc độ lên đến 5.8GHz)', 
'Intel Core i9-13900K là CPU cao cấp nhất của Intel thuộc thế hệ thứ 13 (Raptor Lake). Với 24 nhân (8 P-cores + 16 E-cores), 32 luồng, xung nhịp turbo lên đến 5.8GHz và 36MB cache, đây là lựa chọn lý tưởng cho những người dùng cần hiệu năng tối đa cho gaming và các tác vụ đa nhiệm nặng.', 
16990000, 15500000, 50, 1, 1, 'active'),

(11, 2, 'Intel Core i7-13700K', 'intel-core-i7-13700k', 'CPU-I7-13700K', 
'CPU Intel Core i7-13700K (16 nhân/24 luồng, 30MB Cache, tốc độ lên đến 5.4GHz)', 
'Intel Core i7-13700K là CPU cao cấp của Intel thuộc thế hệ thứ 13 (Raptor Lake). Với 16 nhân (8 P-cores + 8 E-cores), 24 luồng, xung nhịp turbo lên đến 5.4GHz và 30MB cache, đây là lựa chọn cân bằng giữa hiệu năng và giá thành cho các game thủ và người dùng sáng tạo nội dung.', 
11990000, 10800000, 75, 1, 1, 'active'),

(12, 3, 'AMD Ryzen 9 7950X', 'amd-ryzen-9-7950x', 'CPU-R9-7950X', 
'CPU AMD Ryzen 9 7950X (16 nhân/32 luồng, 80MB Cache, tốc độ lên đến 5.7GHz)', 
'AMD Ryzen 9 7950X là CPU cao cấp nhất của AMD thuộc dòng Ryzen 7000 Series (Zen 4). Với 16 nhân, 32 luồng, xung nhịp boost lên đến 5.7GHz và 80MB cache (64MB L3 + 16MB L2), đây là lựa chọn mạnh mẽ cho các công việc đòi hỏi khả năng xử lý đa luồng cao như render, biên dịch code và gaming ở mức cực cao.', 
16790000, 15200000, 40, 1, 1, 'active'),

(12, 3, 'AMD Ryzen 7 7700X', 'amd-ryzen-7-7700x', 'CPU-R7-7700X', 
'CPU AMD Ryzen 7 7700X (8 nhân/16 luồng, 40MB Cache, tốc độ lên đến 5.4GHz)', 
'AMD Ryzen 7 7700X là CPU tầm trung cao cấp của AMD thuộc dòng Ryzen 7000 Series (Zen 4). Với 8 nhân, 16 luồng, xung nhịp boost lên đến 5.4GHz và 40MB cache (32MB L3 + 8MB L2), đây là lựa chọn cân bằng giữa hiệu năng và giá thành cho gaming và các tác vụ sáng tạo nội dung.', 
9990000, 8800000, 60, 1, 1, 'active');

-- Thêm dữ liệu cho Products - Mainboard
INSERT INTO Products (category_id, brand_id, name, slug, sku, short_description, description, price, cost_price, stock, is_featured, is_new, status) VALUES
(13, 1, 'Wistron Z790 Prime Gaming', 'wistron-z790-prime-gaming', 'MB-W-Z790-PRIME', 
'Bo mạch chủ Wistron Z790 Prime Gaming (Chipset Intel Z790, Socket LGA1700, ATX)', 
'Bo mạch chủ Wistron Z790 Prime Gaming là mainboard cao cấp cho CPU Intel thế hệ 12, 13. Sản phẩm sở hữu thiết kế tản nhiệt hiệu quả, hỗ trợ RAM DDR5, PCIe 5.0, nhiều khe M.2 tốc độ cao và hệ thống âm thanh cao cấp. Lý tưởng cho các hệ thống gaming và workstation hiệu năng cao.', 
7990000, 6500000, 30, 1, 1, 'active'),

(14, 1, 'Wistron X670E Creator Pro', 'wistron-x670e-creator-pro', 'MB-W-X670E-PRO', 
'Bo mạch chủ Wistron X670E Creator Pro (Chipset AMD X670E, Socket AM5, ATX)', 
'Bo mạch chủ Wistron X670E Creator Pro là giải pháp cao cấp cho CPU AMD Ryzen 7000. Mainboard sở hữu VRM mạnh mẽ, hỗ trợ RAM DDR5, PCIe 5.0, nhiều khe M.2 và cổng kết nối đa dạng. Được thiết kế đặc biệt cho các creator và dân chuyên nghiệp cần độ ổn định và hiệu năng cao.', 
9490000, 7900000, 25, 1, 1, 'active');

-- Thêm dữ liệu cho Products - RAM
INSERT INTO Products (category_id, brand_id, name, slug, sku, short_description, description, price, cost_price, stock, is_featured, is_new, status) VALUES
(15, 6, 'Kingston Fury Beast DDR4 32GB', 'kingston-fury-beast-ddr4-32gb', 'RAM-KF-DDR4-32', 
'RAM Kingston Fury Beast RGB 32GB (2x16GB) DDR4 3600MHz', 
'RAM Kingston Fury Beast RGB 32GB (2x16GB) DDR4 3600MHz là bộ nhớ hiệu năng cao với hiệu ứng RGB đẹp mắt. Thiết kế tản nhiệt hiệu quả, timing thấp và khả năng ép xung tốt, đáp ứng nhu cầu gaming và làm việc đa nhiệm. Kit RAM này tương thích với cả nền tảng Intel và AMD, đảm bảo hoạt động ổn định ở tần số 3600MHz.', 
2490000, 1900000, 100, 1, 0, 'active'),

(16, 6, 'Kingston Fury Beast DDR5 32GB', 'kingston-fury-beast-ddr5-32gb', 'RAM-KF-DDR5-32', 
'RAM Kingston Fury Beast 32GB (2x16GB) DDR5 6000MHz', 
'RAM Kingston Fury Beast 32GB (2x16GB) DDR5 6000MHz là bộ nhớ thế hệ mới với tốc độ cực cao. Sản phẩm sử dụng công nghệ PMIC tích hợp, hỗ trợ Intel XMP 3.0, đem lại hiệu năng vượt trội cho các hệ thống máy tính thế hệ mới sử dụng CPU Intel thế hệ 12, 13 và AMD Ryzen 7000 series.', 
3990000, 3200000, 70, 1, 1, 'active');

-- Thêm dữ liệu cho Products - SSD
INSERT INTO Products (category_id, brand_id, name, slug, sku, short_description, description, price, cost_price, stock, is_featured, is_new, status) VALUES
(17, 4, 'Samsung 990 PRO 2TB', 'samsung-990-pro-2tb', 'SSD-SS-990P-2TB', 
'Ổ cứng SSD Samsung 990 PRO 2TB NVMe M.2 PCIe 4.0', 
'Samsung 990 PRO 2TB là ổ SSD NVMe hiệu năng cao với tốc độ đọc/ghi lên đến 7450/6900 MB/s. Sử dụng bộ điều khiển Samsung tự phát triển và công nghệ V-NAND thế hệ mới, 990 PRO cung cấp hiệu suất hàng đầu cho gaming, xử lý video 4K/8K và các ứng dụng AI. Ổ cứng đi kèm giải pháp tản nhiệt hiệu quả và phần mềm Samsung Magician để tối ưu hiệu suất.', 
5990000, 4800000, 50, 1, 1, 'active'),

(18, 7, 'Western Digital Blue SSD 1TB', 'wd-blue-ssd-1tb', 'SSD-WD-BLUE-1TB', 
'Ổ cứng SSD Western Digital Blue 1TB SATA III 2.5"', 
'Western Digital Blue SSD 1TB là ổ cứng thể rắn chuẩn SATA III với tốc độ đọc/ghi lên đến 560/530 MB/s. Thiết kế 2.5 inch chuẩn giúp dễ dàng lắp đặt vào laptop và PC. Sản phẩm có độ bền cao, tiết kiệm điện năng và hoạt động êm ái, phù hợp cho việc nâng cấp từ ổ HDD truyền thống.', 
1990000, 1500000, 80, 0, 0, 'active');

-- Thêm dữ liệu cho Products - GPU
INSERT INTO Products (category_id, brand_id, name, slug, sku, short_description, description, price, cost_price, stock, is_featured, is_new, status) VALUES
(4, 5, 'NVIDIA GeForce RTX 4080 Wistron OC Edition', 'nvidia-rtx-4080-wistron-oc', 'GPU-RTX4080-WOC', 
'Card màn hình NVIDIA GeForce RTX 4080 16GB Wistron OC Edition', 
'NVIDIA GeForce RTX 4080 Wistron OC Edition là card đồ họa cao cấp với 16GB VRAM GDDR6X, kiến trúc NVIDIA Ada Lovelace, và công nghệ RT Core thế hệ 3. Card được trang bị hệ thống làm mát cao cấp với 3 quạt, tản nhiệt kích thước lớn và được ép xung sẵn để đem lại hiệu năng vượt trội trong game AAA và các ứng dụng đồ họa chuyên nghiệp.', 
29990000, 26000000, 15, 1, 1, 'active'),

(4, 3, 'AMD Radeon RX 7900 XTX Wistron Gaming', 'amd-rx-7900-xtx-wistron', 'GPU-RX7900XTX-W', 
'Card màn hình AMD Radeon RX 7900 XTX 24GB Wistron Gaming', 
'AMD Radeon RX 7900 XTX Wistron Gaming là card đồ họa cao cấp với 24GB VRAM GDDR6, kiến trúc RDNA 3 mới nhất của AMD. Card được thiết kế với hệ thống làm mát hiệu quả, cấu trúc 3 quạt, công nghệ Zero Fan khi ở nhiệt độ thấp và đèn RGB đồng bộ. Sản phẩm mang lại hiệu năng mạnh mẽ cho gaming ở độ phân giải 4K và các tác vụ đồ họa chuyên nghiệp.', 
25990000, 22500000, 20, 1, 1, 'active');

-- Thêm dữ liệu cho Products - PSU
INSERT INTO Products (category_id, brand_id, name, slug, sku, short_description, description, price, cost_price, stock, is_featured, is_new, status) VALUES
(7, 8, 'Corsair RM1000x', 'corsair-rm1000x', 'PSU-CS-RM1000X', 
'Nguồn máy tính Corsair RM1000x 1000W 80 Plus Gold', 
'Corsair RM1000x là nguồn máy tính cao cấp công suất 1000W với chứng nhận 80 Plus Gold, hiệu suất lên đến 90%. Sản phẩm sử dụng tụ điện Nhật Bản chất lượng cao, quạt 135mm với chế độ Zero RPM khi hoạt động ở tải thấp, và cáp hoàn toàn có thể tháo rời. Nguồn cung cấp điện áp ổn định, phù hợp cho các hệ thống máy tính cao cấp với nhiều linh kiện và card đồ họa mạnh.', 
4990000, 4100000, 30, 1, 0, 'active'),

(7, 1, 'Wistron Titanium 850W', 'wistron-titanium-850w', 'PSU-W-TI850', 
'Nguồn máy tính Wistron Titanium 850W 80 Plus Titanium', 
'Wistron Titanium 850W là nguồn cao cấp với chứng nhận 80 Plus Titanium, hiệu suất lên đến 94%. Sản phẩm được thiết kế với các linh kiện cao cấp, cáp full modular, quạt thông minh với chế độ semi-fanless, và các tính năng bảo vệ toàn diện OVP/UVP/OPP/SCP/OTP. Nguồn cung cấp điện áp cực kỳ ổn định cho các hệ thống workstation và máy tính gaming cao cấp.', 
5490000, 4600000, 25, 1, 1, 'active');

-- Thêm dữ liệu cho Products - Case
INSERT INTO Products (category_id, brand_id, name, slug, sku, short_description, description, price, cost_price, stock, is_featured, is_new, status) VALUES
(9, 1, 'Wistron Phantom Pro', 'wistron-phantom-pro', 'CASE-W-PHANTOM', 
'Case máy tính Wistron Phantom Pro Tempered Glass RGB', 
'Wistron Phantom Pro là case máy tính mid-tower cao cấp với thiết kế hiện đại. Sản phẩm sử dụng kính cường lực hai bên, hỗ trợ mainboard từ Mini-ITX đến E-ATX, đi kèm 4 quạt RGB 120mm và bộ điều khiển. Case được thiết kế tối ưu cho luồng không khí, hỗ trợ tản nhiệt nước với radiator lên đến 360mm, và quản lý cáp thông minh. Lý tưởng cho những người đam mê máy tính muốn xây dựng hệ thống mạnh mẽ với hiệu ứng ánh sáng ấn tượng.', 
2990000, 2300000, 40, 1, 1, 'active');

-- Thêm dữ liệu cho Products - Tản nhiệt
INSERT INTO Products (category_id, brand_id, name, slug, sku, short_description, description, price, cost_price, stock, is_featured, is_new, status) VALUES
(8, 1, 'Wistron Glacier AIO 360mm', 'wistron-glacier-aio-360mm', 'COOL-W-GL-360', 
'Tản nhiệt nước All-in-One Wistron Glacier 360mm RGB', 
'Tản nhiệt nước AIO Wistron Glacier 360mm là giải pháp tản nhiệt cao cấp với radiator 360mm, 3 quạt 120mm ARGB đồng bộ, bơm nước hiệu suất cao và block CPU bằng đồng nguyên khối. Hỗ trợ tất cả socket CPU Intel và AMD hiện đại, đem lại hiệu năng làm mát vượt trội cho cả gaming và ép xung. Hệ thống điều khiển RGB được tích hợp, tương thích với các hệ sinh thái đèn của các hãng mainboard lớn.', 
3690000, 2800000, 15, 1, 1, 'active'),

(8, 8, 'Corsair H150i Elite Capellix', 'corsair-h150i-elite-capellix', 'COOL-CS-H150I', 
'Tản nhiệt nước All-in-One Corsair H150i Elite Capellix 360mm', 
'Corsair H150i Elite Capellix là tản nhiệt nước AIO cao cấp với radiator 360mm, 3 quạt ML120 RGB, và đèn LED Capellix cực sáng. Sản phẩm đi kèm bộ điều khiển iCUE Commander CORE, cho phép điều chỉnh hoàn toàn hiệu ứng ánh sáng và tốc độ quạt. Tản nhiệt hỗ trợ tất cả socket Intel và AMD mới nhất, với hiệu suất làm mát vượt trội cho các CPU cao cấp và khả năng ép xung.', 
4590000, 3700000, 10, 1, 0, 'active'),

(8, 1, 'Wistron Frost Tower Cooler', 'wistron-frost-tower', 'COOL-W-FROST', 
'Tản nhiệt khí Wistron Frost Tower RGB', 
'Tản nhiệt khí Wistron Frost Tower là tản nhiệt CPU dạng tháp với 6 ống đồng trực tiếp, thiết kế dual-tower với 2 quạt 120mm PWM ARGB. Sản phẩm có khả năng tản nhiệt mạnh mẽ lên đến 250W TDP, phù hợp với các CPU cao cấp của cả Intel và AMD. Đèn RGB đồng bộ được tích hợp và tương thích với các hệ thống đèn của mainboard phổ biến. Thiết kế tối ưu luồng không khí và độ ồn thấp.', 
1490000, 1100000, 25, 0, 1, 'active');

-- Thêm dữ liệu cho Products - HDD
INSERT INTO Products (category_id, brand_id, name, slug, sku, short_description, description, price, cost_price, stock, is_featured, is_new, status) VALUES
(6, 7, 'Western Digital Gold 18TB', 'wd-gold-18tb', 'HDD-WD-GOLD-18TB', 
'Ổ cứng HDD Western Digital Gold 18TB Enterprise Class', 
'Western Digital Gold 18TB là ổ cứng Enterprise Class dành riêng cho hệ thống máy chủ, NAS và trung tâm dữ liệu. Với dung lượng khổng lồ 18TB, tốc độ quay 7200RPM, bộ đệm 512MB và công nghệ HelioSeal (nạp khí Helium), ổ cứng mang lại hiệu suất và độ tin cậy cực cao. Được thiết kế để hoạt động 24/7 với MTBF lên đến 2.5 triệu giờ, phù hợp cho các ứng dụng doanh nghiệp, lưu trữ đám mây và giải pháp sao lưu dữ liệu dung lượng lớn.', 
12900000, 10500000, 10, 1, 0, 'active'),

(6, 7, 'Western Digital Black 6TB', 'wd-black-6tb', 'HDD-WD-BLACK-6TB', 
'Ổ cứng HDD Western Digital Black 6TB Performance', 
'WD Black 6TB là ổ cứng hiệu năng cao với tốc độ quay 7200RPM và bộ đệm 256MB. Được thiết kế cho các người dùng đòi hỏi hiệu năng cao như game thủ, nhà thiết kế đồ họa và các nhà sáng tạo nội dung. Ổ cứng cung cấp tốc độ đọc/ghi nhanh, độ trễ thấp và khả năng xử lý khối lượng công việc nặng. Công nghệ StableTrac và Dynamic Cache giúp tối ưu hóa hiệu suất trong các tác vụ đòi hỏi cao.', 
4990000, 3800000, 25, 0, 0, 'active'),

(6, 4, 'Samsung Exos X20 20TB', 'samsung-exos-x20-20tb', 'HDD-SS-EXOS-20TB', 
'Ổ cứng HDD Samsung Exos X20 20TB Enterprise', 
'Samsung Exos X20 20TB là ổ cứng doanh nghiệp dung lượng cực lớn với công nghệ helium và tốc độ quay 7200RPM. Thiết kế cho các môi trường data center, máy chủ và NAS doanh nghiệp, ổ cứng cung cấp hiệu suất cao với tốc độ truyền dữ liệu lên đến 270MB/s và bộ đệm 512MB. Exos X20 được tối ưu hóa cho độ tin cậy cao với độ bền MTBF 2.5 triệu giờ và khả năng chịu tải công việc 550TB/năm, phù hợp cho lưu trữ dữ liệu lớn và các ứng dụng phân tích dữ liệu.', 
15490000, 12900000, 7, 1, 1, 'active');

-- Thêm dữ liệu cho Products - Server Components
INSERT INTO Products (category_id, brand_id, name, slug, sku, short_description, description, price, cost_price, stock, is_featured, is_new, status)
VALUES
(10, 1, 'Wistron Server RAM 64GB DDR5 ECC', 'wistron-server-ram-64gb-ddr5-ecc', 'SRV-RAM-W-64GB', 
'Bộ nhớ server Wistron 64GB DDR5-4800 ECC Registered DIMM', 
'Bộ nhớ RAM server Wistron 64GB DDR5-4800 ECC Registered DIMM được thiết kế chuyên cho server và workstation cao cấp. Module RAM sử dụng công nghệ kiểm tra và sửa lỗi ECC, tăng độ ổn định và bảo đảm dữ liệu trong môi trường làm việc 24/7. Phù hợp với các hệ thống server Intel Xeon và AMD EPYC thế hệ mới nhất.', 
8990000, 7500000, 20, 1, 1, 'active'),

(10, 1, 'Wistron Server CPU Xeon Platinum 8380', 'wistron-server-cpu-xeon-8380', 'SRV-CPU-XEON-8380', 
'CPU Server Intel Xeon Platinum 8380 (40 nhân/80 luồng, 60MB Cache)', 
'Intel Xeon Platinum 8380 là CPU server hiệu năng cao với 40 nhân, 80 luồng và 60MB cache. Thiết kế cho hệ thống máy chủ đa socket, hỗ trợ tối đa 8 socket trong một hệ thống, tối ưu cho các ứng dụng ảo hóa, điện toán đám mây, và phân tích dữ liệu lớn. Đi kèm giải pháp tản nhiệt chuyên dụng cho môi trường data center.', 
95900000, 85000000, 5, 1, 1, 'active'),

(10, 1, 'Wistron Server Mainboard S1200', 'wistron-server-mainboard-s1200', 'SRV-MB-W-S1200', 
'Bo mạch chủ máy chủ Wistron S1200 (Dual Socket Intel, 24 DIMM slots)', 
'Bo mạch chủ server Wistron S1200 hỗ trợ 2 CPU Intel Xeon Scalable thế hệ 3, 24 khe RAM DDR4 ECC lên đến 6TB, 8 khe PCIe 4.0, và hệ thống quản lý từ xa tích hợp. Bo mạch được thiết kế với các thành phần chất lượng cao, tối ưu cho môi trường hoạt động liên tục và tải nặng. Phù hợp cho các ứng dụng doanh nghiệp, máy chủ cơ sở dữ liệu và điện toán hiệu năng cao.', 
42900000, 36000000, 8, 1, 1, 'active'),

(10, 1, 'Wistron Server SSD 3.84TB Enterprise', 'wistron-server-ssd-3.84tb', 'SRV-SSD-W-3.84TB', 
'Ổ cứng SSD Wistron Enterprise 3.84TB NVMe U.2', 
'Ổ SSD Server Wistron Enterprise 3.84TB NVMe U.2 được thiết kế đặc biệt cho môi trường server và data center. Với độ bền cao (DWPD 3.0), khả năng chịu tải 24/7, và hiệu năng đọc/ghi tuần tự lên đến 6500/3200 MB/s. Ổ cứng trang bị công nghệ bảo vệ dữ liệu tiên tiến và tích hợp giải pháp quản lý từ xa, phù hợp cho cơ sở dữ liệu, ảo hóa và các ứng dụng doanh nghiệp đòi hỏi hiệu năng cao.', 
27900000, 22000000, 10, 1, 1, 'active');

-- Thêm sản phẩm dành riêng cho Wistron
INSERT INTO Products (category_id, brand_id, name, slug, sku, short_description, description, price, cost_price, stock, is_featured, is_new, status)
VALUES
(10, 1, 'Wistron Enterprise Blade System', 'wistron-enterprise-blade-system', 'SRV-BLADE-W-ENT', 
'Hệ thống máy chủ dạng lưỡi Wistron Enterprise - 14 blade slots, quản lý tập trung', 
'Wistron Enterprise Blade System là giải pháp máy chủ dạng lưỡi cao cấp thiết kế cho các doanh nghiệp và trung tâm dữ liệu. Hệ thống hỗ trợ tới 14 blade server trong một khung gầm 7U, tích hợp hệ thống nguồn dự phòng, quạt làm mát dự phòng, và hệ thống quản lý tập trung tiên tiến. Giải pháp giúp tối ưu không gian, tiết kiệm năng lượng và đơn giản hóa việc bảo trì hệ thống so với các máy chủ rack truyền thống.', 
385000000, 330000000, 2, 1, 1, 'active'),

(10, 1, 'Wistron Dual-Socket Server 2U', 'wistron-dual-socket-server-2u', 'SRV-2U-W-DS', 
'Máy chủ Wistron 2U Dual-Socket chuyên dụng cho doanh nghiệp', 
'Máy chủ Wistron 2U Dual-Socket là giải pháp server chuyên nghiệp cho doanh nghiệp vừa và lớn. Máy chủ hỗ trợ 2 CPU Intel Xeon hoặc AMD EPYC, tối đa 32 DIMM slots với 4TB RAM, 26 khay ổ cứng 2.5" hotswap, 8 cổng mạng 10Gb, và các tính năng bảo mật, quản lý từ xa tiên tiến. Thiết kế tối ưu cho khả năng mở rộng, hiệu suất cao và độ tin cậy trong môi trường hoạt động 24/7.', 
135000000, 110000000, 5, 1, 1, 'active');

-- Thêm dữ liệu cho Product_Variants - CPU
INSERT INTO Product_Variants (product_id, sku, name, attributes, price, stock)
VALUES 
(1, 'CPU-I9-13900K-BOX', 'Intel Core i9-13900K Box', '{"package": "Box", "warranty": "36 months"}', 16990000, 30),
(1, 'CPU-I9-13900K-TRAY', 'Intel Core i9-13900K Tray', '{"package": "Tray", "warranty": "12 months"}', 16490000, 20),

(2, 'CPU-I7-13700K-BOX', 'Intel Core i7-13700K Box', '{"package": "Box", "warranty": "36 months"}', 11990000, 40),
(2, 'CPU-I7-13700K-TRAY', 'Intel Core i7-13700K Tray', '{"package": "Tray", "warranty": "12 months"}', 11490000, 35),

(3, 'CPU-R9-7950X-BOX', 'AMD Ryzen 9 7950X Box', '{"package": "Box", "warranty": "36 months"}', 16790000, 25),
(3, 'CPU-R9-7950X-TRAY', 'AMD Ryzen 9 7950X Tray', '{"package": "Tray", "warranty": "12 months"}', 16290000, 15),

(4, 'CPU-R7-7700X-BOX', 'AMD Ryzen 7 7700X Box', '{"package": "Box", "warranty": "36 months"}', 9990000, 35),
(4, 'CPU-R7-7700X-TRAY', 'AMD Ryzen 7 7700X Tray', '{"package": "Tray", "warranty": "12 months"}', 9490000, 25);

-- Thêm dữ liệu cho Product_Variants - Mainboard
INSERT INTO Product_Variants (product_id, sku, name, attributes, price, stock)
VALUES 
(5, 'MB-W-Z790-PRIME-WIFI', 'Wistron Z790 Prime Gaming WiFi', '{"version": "WiFi", "features": "WiFi 6E + Bluetooth 5.2"}', 8290000, 15),
(5, 'MB-W-Z790-PRIME-STD', 'Wistron Z790 Prime Gaming Standard', '{"version": "Standard", "features": "No WiFi"}', 7990000, 15),

(6, 'MB-W-X670E-PRO-WIFI', 'Wistron X670E Creator Pro WiFi', '{"version": "WiFi", "features": "WiFi 6E + Bluetooth 5.2"}', 9790000, 12),
(6, 'MB-W-X670E-PRO-STD', 'Wistron X670E Creator Pro Standard', '{"version": "Standard", "features": "No WiFi"}', 9490000, 13);

-- Thêm dữ liệu cho Product_Variants - RAM
INSERT INTO Product_Variants (product_id, sku, name, attributes, price, stock)
VALUES 
(7, 'RAM-KF-DDR4-32-RGB', 'Kingston Fury Beast RGB DDR4 32GB', '{"type": "RGB", "speed": "3600MHz"}', 2490000, 50),
(7, 'RAM-KF-DDR4-32-STD', 'Kingston Fury Beast DDR4 32GB', '{"type": "Standard", "speed": "3600MHz"}', 2290000, 50),

(8, 'RAM-KF-DDR5-32-6000', 'Kingston Fury Beast DDR5 32GB 6000MHz', '{"type": "Standard", "speed": "6000MHz"}', 3990000, 35),
(8, 'RAM-KF-DDR5-32-5600', 'Kingston Fury Beast DDR5 32GB 5600MHz', '{"type": "Standard", "speed": "5600MHz"}', 3690000, 35);

-- Thêm dữ liệu cho Product_Variants - SSD
INSERT INTO Product_Variants (product_id, sku, name, attributes, price, stock)
VALUES 
(9, 'SSD-SS-990P-2TB-HS', 'Samsung 990 PRO 2TB with Heatsink', '{"type": "with Heatsink"}', 6290000, 25),
(9, 'SSD-SS-990P-2TB-STD', 'Samsung 990 PRO 2TB Standard', '{"type": "Standard"}', 5990000, 25),

(10, 'SSD-WD-BLUE-1TB-STD', 'Western Digital Blue 1TB Standard', '{"type": "Standard"}', 1990000, 80);

-- Thêm dữ liệu cho Product_Variants - GPU
INSERT INTO Product_Variants (product_id, sku, name, attributes, price, stock)
VALUES 
(11, 'GPU-RTX4080-WOC-OC', 'RTX 4080 Wistron OC Edition', '{"version": "OC", "boost_clock": "2610 MHz"}', 29990000, 10),
(11, 'GPU-RTX4080-WOC-EXOC', 'RTX 4080 Wistron Extreme OC Edition', '{"version": "Extreme OC", "boost_clock": "2640 MHz"}', 30990000, 5),

(12, 'GPU-RX7900XTX-W-STD', 'RX 7900 XTX Wistron Gaming Standard', '{"version": "Standard", "boost_clock": "2500 MHz"}', 25990000, 12),
(12, 'GPU-RX7900XTX-W-OC', 'RX 7900 XTX Wistron Gaming OC', '{"version": "OC", "boost_clock": "2525 MHz"}', 26990000, 8);

-- Thêm dữ liệu cho Product_Variants - PSU
INSERT INTO Product_Variants (product_id, sku, name, attributes, price, stock)
VALUES 
(13, 'PSU-CS-RM1000X-STD', 'Corsair RM1000x Standard', '{"color": "Black", "cables": "Standard"}', 4990000, 20),
(13, 'PSU-CS-RM1000X-WHT', 'Corsair RM1000x White', '{"color": "White", "cables": "White"}', 5290000, 10),

(14, 'PSU-W-TI850-STD', 'Wistron Titanium 850W Standard', '{"color": "Black", "cables": "Standard"}', 5490000, 15),
(14, 'PSU-W-TI850-WHT', 'Wistron Titanium 850W White', '{"color": "White", "cables": "White"}', 5790000, 10);

-- Thêm dữ liệu cho Product_Variants - Case
INSERT INTO Product_Variants (product_id, sku, name, attributes, price, stock)
VALUES 
(15, 'CASE-W-PHANTOM-BLK', 'Wistron Phantom Pro Black', '{"color": "Black", "side_panel": "Tempered Glass"}', 2990000, 25),
(15, 'CASE-W-PHANTOM-WHT', 'Wistron Phantom Pro White', '{"color": "White", "side_panel": "Tempered Glass"}', 3190000, 15);

-- Thêm dữ liệu cho Product_Variants - Tản nhiệt
INSERT INTO Product_Variants (product_id, sku, name, attributes, price, stock)
VALUES 
(16, 'COOL-W-GL-360-BLK', 'Wistron Glacier 360mm - Black', '{"color": "Black", "fans": "3x120mm"}', 3690000, 10),
(16, 'COOL-W-GL-360-WHT', 'Wistron Glacier 360mm - White', '{"color": "White", "fans": "3x120mm"}', 3790000, 5),

(17, 'COOL-CS-H150I-BLK', 'Corsair H150i Elite Capellix - Black', '{"color": "Black", "fans": "3x120mm"}', 4590000, 7),
(17, 'COOL-CS-H150I-WHT', 'Corsair H150i Elite Capellix - White', '{"color": "White", "fans": "3x120mm"}', 4690000, 3),

(18, 'COOL-W-FROST-BLK', 'Wistron Frost Tower - Black', '{"color": "Black", "fans": "2x120mm"}', 1490000, 15),
(18, 'COOL-W-FROST-WHT', 'Wistron Frost Tower - White', '{"color": "White", "fans": "2x120mm"}', 1590000, 10);

-- Thêm dữ liệu cho Product_Variants - HDD
INSERT INTO Product_Variants (product_id, sku, name, attributes, price, stock)
VALUES 
(19, 'HDD-WD-GOLD-18TB-STD', 'Western Digital Gold 18TB Standard', '{"interface": "SATA", "warranty": "5 years"}', 12900000, 10),

(20, 'HDD-WD-BLACK-6TB-STD', 'Western Digital Black 6TB Standard', '{"interface": "SATA", "warranty": "5 years"}', 4990000, 25),

(21, 'HDD-SS-EXOS-20TB-SATA', 'Samsung Exos X20 20TB SATA', '{"interface": "SATA", "warranty": "5 years"}', 15490000, 5),
(21, 'HDD-SS-EXOS-20TB-SAS', 'Samsung Exos X20 20TB SAS', '{"interface": "SAS", "warranty": "5 years"}', 16490000, 2);

-- Thêm dữ liệu cho Product_Variants - Server Components
INSERT INTO Product_Variants (product_id, sku, name, attributes, price, stock)
VALUES 
(22, 'SRV-RAM-W-64GB-STD', 'Wistron Server RAM 64GB DDR5-4800 ECC RDIMM', '{"type": "RDIMM", "speed": "4800MHz"}', 8990000, 15),
(22, 'SRV-RAM-W-64GB-LRDIMM', 'Wistron Server RAM 64GB DDR5-4800 ECC LRDIMM', '{"type": "LRDIMM", "speed": "4800MHz"}', 9490000, 5),

(23, 'SRV-CPU-XEON-8380-BOX', 'Intel Xeon Platinum 8380 Box', '{"package": "Box", "warranty": "36 months"}', 95900000, 3),
(23, 'SRV-CPU-XEON-8380-TRAY', 'Intel Xeon Platinum 8380 Tray', '{"package": "Tray", "warranty": "12 months"}', 93900000, 2),

(24, 'SRV-MB-W-S1200-STD', 'Wistron Server Mainboard S1200 Standard', '{"version": "Standard"}', 42900000, 5),
(24, 'SRV-MB-W-S1200-ENT', 'Wistron Server Mainboard S1200 Enterprise', '{"version": "Enterprise", "features": "Enhanced RAS"}', 45900000, 3),

(25, 'SRV-SSD-W-3.84TB-U2', 'Wistron Enterprise SSD 3.84TB U.2', '{"interface": "U.2", "endurance": "3 DWPD"}', 27900000, 6),
(25, 'SRV-SSD-W-3.84TB-HHHL', 'Wistron Enterprise SSD 3.84TB HHHL', '{"interface": "HHHL AIC", "endurance": "3 DWPD"}', 28900000, 4);

-- Thêm dữ liệu cho Product_Variants - Wistron Enterprise Products
INSERT INTO Product_Variants (product_id, sku, name, attributes, price, stock)
VALUES 
(26, 'SRV-BLADE-W-ENT-STD', 'Wistron Enterprise Blade System Standard', '{"configuration": "Standard", "chassis": "7U"}', 385000000, 1),
(26, 'SRV-BLADE-W-ENT-ADV', 'Wistron Enterprise Blade System Advanced', '{"configuration": "Advanced", "chassis": "7U", "features": "Enhanced Networking"}', 420000000, 1),

(27, 'SRV-2U-W-DS-INTEL', 'Wistron 2U Server Dual Intel Xeon', '{"cpu_platform": "Intel Xeon", "max_cpu": "2x Xeon"}', 135000000, 3),
(27, 'SRV-2U-W-DS-AMD', 'Wistron 2U Server Dual AMD EPYC', '{"cpu_platform": "AMD EPYC", "max_cpu": "2x EPYC"}', 138000000, 2);

-- Thêm dữ liệu cho Product_Images - CPU
INSERT INTO Product_Images (product_id, image_url, position, is_primary)
VALUES 
(1, 'products/cpu/intel_i9_13900k_1.jpg', 1, 1),
(1, 'products/cpu/intel_i9_13900k_2.jpg', 2, 0),
(1, 'products/cpu/intel_i9_13900k_3.jpg', 3, 0),

(2, 'products/cpu/intel_i7_13700k_1.jpg', 1, 1),
(2, 'products/cpu/intel_i7_13700k_2.jpg', 2, 0),

(3, 'products/cpu/amd_ryzen9_7950x_1.jpg', 1, 1),
(3, 'products/cpu/amd_ryzen9_7950x_2.jpg', 2, 0),
(3, 'products/cpu/amd_ryzen9_7950x_3.jpg', 3, 0),

(4, 'products/cpu/amd_ryzen7_7700x_1.jpg', 1, 1),
(4, 'products/cpu/amd_ryzen7_7700x_2.jpg', 2, 0);

-- Thêm dữ liệu cho Product_Images - Mainboard
INSERT INTO Product_Images (product_id, image_url, position, is_primary)
VALUES 
(5, 'products/mainboard/wistron_z790_prime_1.jpg', 1, 1),
(5, 'products/mainboard/wistron_z790_prime_2.jpg', 2, 0),
(5, 'products/mainboard/wistron_z790_prime_3.jpg', 3, 0),

(6, 'products/mainboard/wistron_x670e_pro_1.jpg', 1, 1),
(6, 'products/mainboard/wistron_x670e_pro_2.jpg', 2, 0),
(6, 'products/mainboard/wistron_x670e_pro_3.jpg', 3, 0);

-- Thêm dữ liệu cho Product_Images - RAM
INSERT INTO Product_Images (product_id, image_url, position, is_primary)
VALUES 
(7, 'products/ram/kingston_fury_ddr4_1.jpg', 1, 1),
(7, 'products/ram/kingston_fury_ddr4_2.jpg', 2, 0),

(8, 'products/ram/kingston_fury_ddr5_1.jpg', 1, 1),
(8, 'products/ram/kingston_fury_ddr5_2.jpg', 2, 0);

-- Thêm dữ liệu cho Product_Images - SSD
INSERT INTO Product_Images (product_id, image_url, position, is_primary)
VALUES 
(9, 'products/ssd/samsung_990pro_1.jpg', 1, 1),
(9, 'products/ssd/samsung_990pro_2.jpg', 2, 0),
(9, 'products/ssd/samsung_990pro_3.jpg', 3, 0),

(10, 'products/ssd/wd_blue_1.jpg', 1, 1),
(10, 'products/ssd/wd_blue_2.jpg', 2, 0);

-- Thêm dữ liệu cho Product_Images - GPU
INSERT INTO Product_Images (product_id, image_url, position, is_primary)
VALUES 
(11, 'products/gpu/rtx4080_wistron_1.jpg', 1, 1),
(11, 'products/gpu/rtx4080_wistron_2.jpg', 2, 0),
(11, 'products/gpu/rtx4080_wistron_3.jpg', 3, 0),

(12, 'products/gpu/rx7900xtx_wistron_1.jpg', 1, 1),
(12, 'products/gpu/rx7900xtx_wistron_2.jpg', 2, 0),
(12, 'products/gpu/rx7900xtx_wistron_3.jpg', 3, 0);

-- Thêm dữ liệu cho Product_Images - PSU
INSERT INTO Product_Images (product_id, image_url, position, is_primary)
VALUES 
(13, 'products/psu/corsair_rm1000x_1.jpg', 1, 1),
(13, 'products/psu/corsair_rm1000x_2.jpg', 2, 0),
(13, 'products/psu/corsair_rm1000x_3.jpg', 3, 0),

(14, 'products/psu/wistron_titanium_1.jpg', 1, 1),
(14, 'products/psu/wistron_titanium_2.jpg', 2, 0);

-- Thêm dữ liệu cho Product_Images - Case
INSERT INTO Product_Images (product_id, image_url, position, is_primary)
VALUES 
(15, 'products/case/wistron_phantom_1.jpg', 1, 1),
(15, 'products/case/wistron_phantom_2.jpg', 2, 0),
(15, 'products/case/wistron_phantom_3.jpg', 3, 0),
(15, 'products/case/wistron_phantom_4.jpg', 4, 0);

-- Thêm dữ liệu cho Product_Images - Cooling
INSERT INTO Product_Images (product_id, image_url, position, is_primary)
VALUES 
(16, 'products/cooling/wistron_glacier_360_1.jpg', 1, 1),
(16, 'products/cooling/wistron_glacier_360_2.jpg', 2, 0),
(16, 'products/cooling/wistron_glacier_360_3.jpg', 3, 0),

(17, 'products/cooling/corsair_h150i_1.jpg', 1, 1),
(17, 'products/cooling/corsair_h150i_2.jpg', 2, 0),
(17, 'products/cooling/corsair_h150i_3.jpg', 3, 0),

(18, 'products/cooling/wistron_frost_1.jpg', 1, 1),
(18, 'products/cooling/wistron_frost_2.jpg', 2, 0);

-- Thêm dữ liệu cho Product_Images - HDD
INSERT INTO Product_Images (product_id, image_url, position, is_primary)
VALUES 
(19, 'products/hdd/wd_gold_18tb_1.jpg', 1, 1),
(19, 'products/hdd/wd_gold_18tb_2.jpg', 2, 0),

(20, 'products/hdd/wd_black_6tb_1.jpg', 1, 1),
(20, 'products/hdd/wd_black_6tb_2.jpg', 2, 0),

(21, 'products/hdd/samsung_exos_20tb_1.jpg', 1, 1),
(21, 'products/hdd/samsung_exos_20tb_2.jpg', 2, 0);

-- Thêm dữ liệu cho Product_Images - Server Components
INSERT INTO Product_Images (product_id, image_url, position, is_primary)
VALUES 
(22, 'products/server/ram_server_wistron_1.jpg', 1, 1),
(22, 'products/server/ram_server_wistron_2.jpg', 2, 0),

(23, 'products/server/cpu_xeon_platinum_1.jpg', 1, 1),
(23, 'products/server/cpu_xeon_platinum_2.jpg', 2, 0),

(24, 'products/server/mb_server_wistron_1.jpg', 1, 1),
(24, 'products/server/mb_server_wistron_2.jpg', 2, 0),
(24, 'products/server/mb_server_wistron_3.jpg', 3, 0),

(25, 'products/server/ssd_server_wistron_1.jpg', 1, 1),
(25, 'products/server/ssd_server_wistron_2.jpg', 2, 0);

-- Thêm dữ liệu cho Product_Images - Enterprise Server Products
INSERT INTO Product_Images (product_id, image_url, position, is_primary)
VALUES 
(26, 'products/server/blade_system_wistron_1.jpg', 1, 1),
(26, 'products/server/blade_system_wistron_2.jpg', 2, 0),
(26, 'products/server/blade_system_wistron_3.jpg', 3, 0),

(27, 'products/server/2u_server_wistron_1.jpg', 1, 1),
(27, 'products/server/2u_server_wistron_2.jpg', 2, 0),
(27, 'products/server/2u_server_wistron_3.jpg', 3, 0);

-- Tắt kiểm tra ràng buộc khóa ngoại trước
SET FOREIGN_KEY_CHECKS = 0;

-- Xóa dữ liệu cũ từ các bảng liên quan đến đơn hàng
TRUNCATE TABLE Order_History;
TRUNCATE TABLE Order_Items;
TRUNCATE TABLE Orders;

-- Reset auto_increment
ALTER TABLE Orders AUTO_INCREMENT = 1;
ALTER TABLE Order_Items AUTO_INCREMENT = 1;
ALTER TABLE Order_History AUTO_INCREMENT = 1;

-- Bật lại kiểm tra ràng buộc khóa ngoại
SET FOREIGN_KEY_CHECKS = 1;

-- Thêm dữ liệu cho bảng Orders
INSERT INTO Orders (
    order_code, user_id, subtotal, shipping_fee, tax, discount_amount, total,
    payment_method, payment_status, shipping_method, shipping_method_id, 
    shipping_address, shipping_name, shipping_phone, status, created_at
)
VALUES
('WST22001', 1, 16990000, 30000, 0, 0, 17020000, 
'bank_transfer', 'paid', 'Vận chuyển tiêu chuẩn', 1, 
'123 Đường Cầu Giấy, Q. Cầu Giấy, Hà Nội', 'Công ty TNHH Giải pháp Công nghệ ABC', '0912345678', 'completed', 
DATE_SUB(NOW(), INTERVAL 30 DAY)),

('WST22002', 1, 29990000, 60000, 0, 2990000, 27060000, 
'momo', 'paid', 'Vận chuyển nhanh', 2, 
'456 Đường CMT8, Q.3, TP.HCM', 'Công ty Cổ phần XYZ Technology', '0987654321', 'completed', 
DATE_SUB(NOW(), INTERVAL 20 DAY)),

('WST22003', 1, 9990000, 30000, 0, 0, 10020000, 
'cod', 'pending', 'Vận chuyển tiêu chuẩn', 1, 
'789 Đường Nguyễn Huệ, Q.1, TP.HCM', 'Trung tâm Máy tính Thành Công', '0976543210', 'processing', 
DATE_SUB(NOW(), INTERVAL 5 DAY)),

('WST22004', 1, 42900000, 0, 0, 0, 42900000, 
'bank_transfer', 'pending', 'Miễn phí vận chuyển', 3, 
'101 Đường Điện Biên Phủ, Q. Thanh Khê, Đà Nẵng', 'Công ty TNHH Phát triển Phần mềm DEF', '0909090909', 'pending', 
DATE_SUB(NOW(), INTERVAL 2 DAY)),

('WST22005', 1, 135000000, 0, 0, 0, 135000000, 
'bank_transfer', 'paid', 'Miễn phí vận chuyển', 3, 
'234 Đường Lê Thánh Tôn, Q.1, TP.HCM', 'Tập đoàn Viễn thông GHI', '0912123123', 'completed', 
DATE_SUB(NOW(), INTERVAL 15 DAY)),

('WST22006', 1, 16790000, 30000, 0, 0, 16820000, 
'vnpay', 'paid', 'Vận chuyển tiêu chuẩn', 1, 
'567 Đường Nguyễn Văn Linh, Q.7, TP.HCM', 'Công ty Bán lẻ JKL', '0898989898', 'shipping', 
DATE_SUB(NOW(), INTERVAL 3 DAY));

-- Thêm dữ liệu cho Order_Items sử dụng subquery để lấy variant_id chính xác
-- Đơn hàng 1: Intel Core i9-13900K Box
INSERT INTO Order_Items (order_id, product_id, variant_id, product_name, variant_name, quantity, price, total)
SELECT 
    1, 
    p.product_id, 
    v.variant_id, 
    p.name, 
    v.name, 
    1, 
    v.price, 
    v.price 
FROM 
    Products p, 
    Product_Variants v 
WHERE 
    p.sku = 'CPU-I9-13900K' 
    AND v.sku = 'CPU-I9-13900K-BOX'
    AND v.product_id = p.product_id;

-- Đơn hàng 2: RTX 4080 Wistron OC Edition
INSERT INTO Order_Items (order_id, product_id, variant_id, product_name, variant_name, quantity, price, total)
SELECT 
    2, 
    p.product_id, 
    v.variant_id, 
    p.name, 
    v.name, 
    1, 
    v.price, 
    v.price 
FROM 
    Products p, 
    Product_Variants v 
WHERE 
    p.sku = 'GPU-RTX4080-WOC' 
    AND v.sku = 'GPU-RTX4080-WOC-OC'
    AND v.product_id = p.product_id;

-- Đơn hàng 3: AMD Ryzen 7 7700X Box
INSERT INTO Order_Items (order_id, product_id, variant_id, product_name, variant_name, quantity, price, total)
SELECT 
    3, 
    p.product_id, 
    v.variant_id, 
    p.name, 
    v.name, 
    1, 
    v.price, 
    v.price 
FROM 
    Products p, 
    Product_Variants v 
WHERE 
    p.sku = 'CPU-R7-7700X' 
    AND v.sku = 'CPU-R7-7700X-BOX'
    AND v.product_id = p.product_id;

-- Đơn hàng 4: Wistron Server Mainboard S1200 Standard
INSERT INTO Order_Items (order_id, product_id, variant_id, product_name, variant_name, quantity, price, total)
SELECT 
    4, 
    p.product_id, 
    v.variant_id, 
    p.name, 
    v.name, 
    1, 
    v.price, 
    v.price 
FROM 
    Products p, 
    Product_Variants v 
WHERE 
    p.sku = 'SRV-MB-W-S1200' 
    AND v.sku = 'SRV-MB-W-S1200-STD'
    AND v.product_id = p.product_id;

-- Đơn hàng 5: Wistron 2U Server Dual Intel Xeon
INSERT INTO Order_Items (order_id, product_id, variant_id, product_name, variant_name, quantity, price, total)
SELECT 
    5, 
    p.product_id, 
    v.variant_id, 
    p.name, 
    v.name, 
    1, 
    v.price, 
    v.price 
FROM 
    Products p, 
    Product_Variants v 
WHERE 
    p.sku = 'SRV-2U-W-DS' 
    AND v.sku = 'SRV-2U-W-DS-INTEL'
    AND v.product_id = p.product_id;

-- Đơn hàng 6: AMD Ryzen 9 7950X Box
INSERT INTO Order_Items (order_id, product_id, variant_id, product_name, variant_name, quantity, price, total)
SELECT 
    6, 
    p.product_id, 
    v.variant_id, 
    p.name, 
    v.name, 
    1, 
    v.price, 
    v.price 
FROM 
    Products p, 
    Product_Variants v 
WHERE 
    p.sku = 'CPU-R9-7950X' 
    AND v.sku = 'CPU-R9-7950X-BOX'
    AND v.product_id = p.product_id;

-- Thêm dữ liệu cho Order_History
INSERT INTO Order_History (order_id, user_id, status, note)
VALUES
(1, 1, 'pending', 'Đơn hàng mới tạo'),
(1, 1, 'processing', 'Đã xác nhận thanh toán qua chuyển khoản ngân hàng'),
(1, 1, 'shipping', 'Đơn hàng đã được giao cho đơn vị vận chuyển'),
(1, 1, 'completed', 'Giao hàng thành công, khách hàng đã nhận hàng'),

(2, 1, 'pending', 'Đơn hàng mới tạo'),
(2, 1, 'processing', 'Đã xác nhận thanh toán qua MoMo'),
(2, 1, 'shipping', 'Đơn hàng đang được vận chuyển - Dự kiến giao trong 24h'),
(2, 1, 'completed', 'Giao hàng thành công, khách hàng đã xác nhận hài lòng'),

(3, 1, 'pending', 'Đơn hàng mới tạo'),
(3, 1, 'processing', 'Đơn hàng đang được chuẩn bị, dự kiến giao trong 2-3 ngày'),

(4, 1, 'pending', 'Đơn hàng mới tạo, chờ xác nhận thanh toán'),

(5, 1, 'pending', 'Đơn hàng mới tạo'),
(5, 1, 'processing', 'Đã xác nhận thanh toán qua chuyển khoản ngân hàng'),
(5, 1, 'shipping', 'Đơn hàng đang được vận chuyển - Dự kiến giao trong 48h'),
(5, 1, 'completed', 'Giao hàng thành công, đã lắp đặt và hướng dẫn sử dụng cho khách hàng'),

(6, 1, 'pending', 'Đơn hàng mới tạo'),
(6, 1, 'processing', 'Đã xác nhận thanh toán qua VNPay'),
(6, 1, 'shipping', 'Đơn hàng đang trên đường giao - Mã vận đơn WSTN123456789');