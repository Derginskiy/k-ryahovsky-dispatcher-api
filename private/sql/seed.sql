SET NAMES utf8mb4;
INSERT IGNORE INTO appeal_types (name) VALUES
('Протечка'),('Электроснабжение'),('Кровля'),('Лифт'),('Уборка'),('Аварийная ситуация'),('Отопление');
INSERT IGNORE INTO houses (address,district,building_type,floors,entrances,apartments_count,description,created_at)
VALUES ('пр. Просвещения, д. 45, к. 1','Выборгский','panel',9,4,144,'Учебный дом',NOW());
INSERT IGNORE INTO executors (name,specialization,phone,zone,status,created_at)
VALUES ('Бригада № 1','plumbing','+70000000023','Выборгский','active',NOW());
