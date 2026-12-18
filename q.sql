SELECT c.code, n.name, u.short_name, c.classification FROM vpp_categories c JOIN vpp_names n ON n.id=c.vpp_names_id JOIN units u ON u.id=c.unit_id WHERE c.created_by LIKE 'Import Trang%' AND c.code IN ('P00224','P00225','P00226','P00230','P00278');
SELECT COUNT(*) hist FROM vpp_category_histories WHERE created_by LIKE 'Import Trang%';
SELECT COUNT(*) units_new FROM units WHERE created_by LIKE 'Import Trang%';
