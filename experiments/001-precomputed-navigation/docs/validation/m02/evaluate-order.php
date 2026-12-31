<?php
require '/experiment/vendor/autoload.php';
use EngineeringNotes\Navigation\Database;
use EngineeringNotes\Navigation\CatalogRepository;
use EngineeringNotes\Navigation\MenuBuilder;
use EngineeringNotes\Navigation\MenuSerializer;
$db=Database::connect();
$sql=file_get_contents('/validation/' . ($argv[1] ?? 'join-order.sql'));
$start=hrtime(true);
$counts=[];
foreach($db->query($sql) as $row){$counts[(int)$row['ancestor_id']]=(int)$row['product_count'];}
$ms=(hrtime(true)-$start)/1e6;
$body=(new MenuSerializer())->serialize((new MenuBuilder((new CatalogRepository($db))->categories()))->build($counts));
echo json_encode(['query_ms'=>$ms,'menu_sha256'=>hash('sha256',$body),'php_peak_allocated_bytes'=>memory_get_peak_usage(true),
 'explain'=>json_decode($db->query('EXPLAIN FORMAT=JSON '.$sql)->fetchColumn(),true),
 'analyze'=>$db->query('EXPLAIN ANALYZE FORMAT=TREE '.$sql)->fetchColumn()],JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR),PHP_EOL;
