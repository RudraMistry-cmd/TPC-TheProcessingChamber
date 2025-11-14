-- Migration: seed sample states and delivery pincodes
-- Adds 10 states and 15 pincodes each (150 entries). Safe to run multiple times (uses INSERT IGNORE).

START TRANSACTION;

-- Insert 10 states
INSERT IGNORE INTO states (name, code) VALUES
('Karnataka','KA'),
('Maharashtra','MH'),
('Delhi','DL'),
('Tamil Nadu','TN'),
('Telangana','TS'),
('Andhra Pradesh','AP'),
('Kerala','KL'),
('Gujarat','GJ'),
('Rajasthan','RJ'),
('West Bengal','WB');

-- Karnataka (KA) pincodes (Bengaluru / Mysuru / Mangalore sample)
SET @sid = (SELECT id FROM states WHERE name = 'Karnataka' LIMIT 1);
INSERT IGNORE INTO delivery_pincodes (pincode, state_id, city, is_active, cod_available, shipping_cost) VALUES
('560001', @sid, 'Bengaluru GPO', 1, 1, 40.00),
('560002', @sid, 'Bengaluru', 1, 1, 45.00),
('560003', @sid, 'Bengaluru', 1, 1, 45.00),
('560004', @sid, 'Bengaluru', 1, 1, 50.00),
('560005', @sid, 'Bengaluru', 1, 1, 50.00),
('570001', @sid, 'Mysuru', 1, 1, 60.00),
('570002', @sid, 'Mysuru', 1, 1, 60.00),
('575001', @sid, 'Mangalore', 1, 1, 70.00),
('575002', @sid, 'Mangalore', 1, 1, 70.00),
('580001', @sid, 'Hubli', 1, 1, 65.00),
('580002', @sid, 'Hubli', 1, 1, 65.00),
('590001', @sid, 'Belgaum', 1, 1, 75.00),
('591001', @sid, 'Dharwad', 1, 1, 68.00),
('562106', @sid, 'Bengaluru South', 1, 1, 42.50),
('562107', @sid, 'Bengaluru East', 1, 1, 43.00);

-- Maharashtra (MH) pincodes (Mumbai / Pune sample)
SET @sid = (SELECT id FROM states WHERE name = 'Maharashtra' LIMIT 1);
INSERT IGNORE INTO delivery_pincodes (pincode, state_id, city, is_active, cod_available, shipping_cost) VALUES
('400001', @sid, 'Mumbai GPO', 1, 1, 50.00),
('400002', @sid, 'Mumbai', 1, 1, 55.00),
('400003', @sid, 'Mumbai', 1, 1, 55.00),
('400004', @sid, 'Mumbai', 1, 1, 60.00),
('400005', @sid, 'Mumbai', 1, 1, 60.00),
('411001', @sid, 'Pune', 1, 1, 48.00),
('411002', @sid, 'Pune', 1, 1, 48.00),
('412001', @sid, 'Sangli', 1, 1, 70.00),
('413001', @sid, 'Solapur', 1, 1, 68.00),
('422001', @sid, 'Nashik', 1, 1, 65.00),
('440001', @sid, 'Nagpur', 1, 1, 72.00),
('431001', @sid, 'Aurangabad', 1, 1, 69.00),
('425001', @sid, 'Dhule', 1, 1, 75.00),
('416001', @sid, 'Kolhapur', 1, 1, 67.00),
('421001', @sid, 'Satara', 1, 0, 68.00);

-- Delhi (DL) pincodes
SET @sid = (SELECT id FROM states WHERE name = 'Delhi' LIMIT 1);
INSERT IGNORE INTO delivery_pincodes (pincode, state_id, city, is_active, cod_available, shipping_cost) VALUES
('110001', @sid, 'New Delhi', 1, 1, 35.00),
('110002', @sid, 'Connaught Place', 1, 1, 35.00),
('110003', @sid, 'Chanakyapuri', 1, 1, 37.00),
('110004', @sid, 'Kashmere Gate', 1, 1, 36.00),
('110005', @sid, 'Narela', 1, 1, 40.00),
('110006', @sid, 'Saket', 1, 1, 38.00),
('110007', @sid, 'Dwarka', 1, 1, 39.00),
('110008', @sid, 'Rohini', 1, 1, 39.00),
('110009', @sid, 'Karol Bagh', 1, 1, 36.50),
('110010', @sid, 'Lajpat Nagar', 1, 1, 36.50),
('110011', @sid, 'Vasant Kunj', 1, 1, 37.50),
('110012', @sid, 'Preet Vihar', 1, 1, 36.00),
('110013', @sid, 'Mayur Vihar', 1, 0, 40.00),
('110014', @sid, 'Jangpura', 1, 1, 36.00),
('110015', @sid, 'Patel Nagar', 1, 1, 35.50);

-- Tamil Nadu (TN) pincodes (Chennai)
SET @sid = (SELECT id FROM states WHERE name = 'Tamil Nadu' LIMIT 1);
INSERT IGNORE INTO delivery_pincodes (pincode, state_id, city, is_active, cod_available, shipping_cost) VALUES
('600001', @sid, 'Chennai GPO', 1, 1, 42.00),
('600002', @sid, 'Chennai', 1, 1, 42.00),
('600003', @sid, 'Chennai', 1, 1, 45.00),
('600004', @sid, 'Chennai', 1, 1, 45.00),
('600005', @sid, 'Chennai', 1, 1, 46.00),
('603002', @sid, 'Tambaram', 1, 1, 50.00),
('603203', @sid, 'Chromepet', 1, 1, 50.00),
('605001', @sid, 'Kanchipuram', 1, 1, 60.00),
('606001', @sid, 'Cuddalore', 1, 1, 70.00),
('607001', @sid, 'Villupuram', 1, 1, 75.00),
('611001', @sid, 'Thanjavur', 1, 1, 72.00),
('614001', @sid, 'Nagapattinam', 1, 1, 74.00),
('615001', @sid, 'Tiruchirappalli', 1, 1, 68.00),
('620001', @sid, 'Tirunelveli', 1, 1, 76.00),
('623001', @sid, 'Thoothukudi', 1, 1, 78.00);

-- Telangana (TS) pincodes (Hyderabad)
SET @sid = (SELECT id FROM states WHERE name = 'Telangana' LIMIT 1);
INSERT IGNORE INTO delivery_pincodes (pincode, state_id, city, is_active, cod_available, shipping_cost) VALUES
('500001', @sid, 'Hyderabad GPO', 1, 1, 45.00),
('500002', @sid, 'Hyderabad', 1, 1, 45.00),
('500003', @sid, 'Hyderabad', 1, 1, 46.00),
('500004', @sid, 'Hyderabad', 1, 1, 47.00),
('500005', @sid, 'Hyderabad', 1, 1, 47.00),
('501001', @sid, 'Rangareddy', 1, 1, 55.00),
('502001', @sid, 'Nalgonda', 1, 1, 65.00),
('503001', @sid, 'Mahbubnagar', 1, 1, 68.00),
('504001', @sid, 'Warangal', 1, 1, 70.00),
('505001', @sid, 'Khammam', 1, 0, 75.00),
('506001', @sid, 'Adilabad', 1, 1, 80.00),
('507001', @sid, 'Nizamabad', 1, 1, 78.00),
('508001', @sid, 'Medak', 1, 1, 72.00),
('509001', @sid, 'Suryapet', 1, 1, 68.00),
('500081', @sid, 'Madhapur', 1, 1, 50.00);

-- Andhra Pradesh (AP) pincodes
SET @sid = (SELECT id FROM states WHERE name = 'Andhra Pradesh' LIMIT 1);
INSERT IGNORE INTO delivery_pincodes (pincode, state_id, city, is_active, cod_available, shipping_cost) VALUES
('520001', @sid, 'Vijayawada GPO', 1, 1, 55.00),
('520002', @sid, 'Vijayawada', 1, 1, 55.00),
('520003', @sid, 'Vijayawada', 1, 1, 55.00),
('521001', @sid, 'Guntur', 1, 1, 58.00),
('522001', @sid, 'Nellore', 1, 1, 60.00),
('523001', @sid, 'Ongole', 1, 1, 62.00),
('524001', @sid, 'Tirupati', 1, 1, 65.00),
('525001', @sid, 'Kurnool', 1, 1, 66.00),
('526001', @sid, 'Anantapur', 1, 1, 68.00),
('527001', @sid, 'Kadapa', 1, 1, 70.00),
('528001', @sid, 'Chittoor', 1, 1, 72.00),
('529001', @sid, 'Srikakulam', 1, 1, 74.00),
('530001', @sid, 'Visakhapatnam', 1, 1, 60.00),
('531001', @sid, 'Vizianagaram', 1, 1, 65.00),
('532001', @sid, 'Bhimavaram', 1, 1, 63.00);

-- Kerala (KL) pincodes
SET @sid = (SELECT id FROM states WHERE name = 'Kerala' LIMIT 1);
INSERT IGNORE INTO delivery_pincodes (pincode, state_id, city, is_active, cod_available, shipping_cost) VALUES
('682001', @sid, 'Kochi', 1, 1, 50.00),
('682002', @sid, 'Kochi', 1, 1, 50.00),
('682003', @sid, 'Ernakulam', 1, 1, 52.00),
('683001', @sid, 'Alappuzha', 1, 1, 55.00),
('684001', @sid, 'Kollam', 1, 1, 58.00),
('685001', @sid, 'Kozhikode', 1, 1, 60.00),
('686001', @sid, 'Thrissur', 1, 1, 56.00),
('687001', @sid, 'Palakkad', 1, 1, 59.00),
('688001', @sid, 'Malappuram', 1, 1, 57.00),
('689001', @sid, 'Wayanad', 1, 0, 80.00),
('690001', @sid, 'Thiruvananthapuram', 1, 1, 54.00),
('691001', @sid, 'Kottayam', 1, 1, 53.00),
('692001', @sid, 'Idukki', 1, 1, 75.00),
('693001', @sid, 'Pathanamthitta', 1, 1, 60.00),
('694001', @sid, 'Kasaragod', 1, 1, 70.00);

-- Gujarat (GJ) pincodes
SET @sid = (SELECT id FROM states WHERE name = 'Gujarat' LIMIT 1);
INSERT IGNORE INTO delivery_pincodes (pincode, state_id, city, is_active, cod_available, shipping_cost) VALUES
('380001', @sid, 'Ahmedabad GPO', 1, 1, 55.00),
('380002', @sid, 'Ahmedabad', 1, 1, 55.00),
('380003', @sid, 'Ahmedabad', 1, 1, 58.00),
('382001', @sid, 'Gandhinagar', 1, 1, 60.00),
('383001', @sid, 'Bhavnagar', 1, 1, 70.00),
('384001', @sid, 'Bharuch', 1, 1, 68.00),
('385001', @sid, 'Anand', 1, 1, 62.00),
('386001', @sid, 'Nadiad', 1, 1, 63.00),
('390001', @sid, 'Rajkot', 1, 1, 66.00),
('395001', @sid, 'Surat', 1, 1, 64.00),
('396001', @sid, 'Valsad', 1, 1, 70.00),
('394001', @sid, 'Vadodara', 1, 1, 65.00),
('391001', @sid, 'Jamnagar', 1, 1, 72.00),
('392001', @sid, 'Porbandar', 1, 1, 75.00),
('393001', @sid, 'Bhuj', 1, 1, 80.00);

-- Rajasthan (RJ) pincodes
SET @sid = (SELECT id FROM states WHERE name = 'Rajasthan' LIMIT 1);
INSERT IGNORE INTO delivery_pincodes (pincode, state_id, city, is_active, cod_available, shipping_cost) VALUES
('302001', @sid, 'Jaipur GPO', 1, 1, 60.00),
('302002', @sid, 'Jaipur', 1, 1, 60.00),
('303001', @sid, 'Ajmer', 1, 1, 70.00),
('304001', @sid, 'Bikaner', 1, 1, 75.00),
('305001', @sid, 'Jodhpur', 1, 1, 72.00),
('306001', @sid, 'Udaipur', 1, 1, 73.00),
('307001', @sid, 'Alwar', 1, 1, 68.00),
('308001', @sid, 'Sikar', 1, 1, 69.00),
('309001', @sid, 'Kota', 1, 1, 71.00),
('311001', @sid, 'Tonk', 1, 1, 74.00),
('312001', @sid, 'Bharatpur', 1, 1, 65.00),
('313001', @sid, 'Dausa', 1, 1, 66.00),
('314001', @sid, 'Baran', 1, 1, 80.00),
('315001', @sid, 'Banswara', 1, 0, 85.00),
('316001', @sid, 'Dholpur', 1, 1, 70.00);

-- West Bengal (WB) pincodes (Kolkata)
SET @sid = (SELECT id FROM states WHERE name = 'West Bengal' LIMIT 1);
INSERT IGNORE INTO delivery_pincodes (pincode, state_id, city, is_active, cod_available, shipping_cost) VALUES
('700001', @sid, 'Kolkata GPO', 1, 1, 45.00),
('700002', @sid, 'Kolkata', 1, 1, 45.00),
('700003', @sid, 'Kolkata', 1, 1, 46.00),
('700004', @sid, 'Kolkata', 1, 1, 47.00),
('700005', @sid, 'Howrah', 1, 1, 48.00),
('711101', @sid, 'Hooghly', 1, 1, 50.00),
('713101', @sid, 'Burdwan', 1, 1, 52.00),
('721101', @sid, 'North 24 Parganas', 1, 1, 49.00),
('722101', @sid, 'South 24 Parganas', 1, 1, 50.00),
('723101', @sid, 'Malda', 1, 1, 60.00),
('724101', @sid, 'Dinajpur', 1, 1, 65.00),
('725101', @sid, 'Cooch Behar', 1, 1, 70.00),
('726101', @sid, 'Jalpaiguri', 1, 1, 68.00),
('727101', @sid, 'Alipurduar', 1, 1, 72.00),
('728101', @sid, 'Kalimpong', 1, 0, 85.00);

COMMIT;

-- End of seed migration


