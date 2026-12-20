<?php

namespace app\assets;

class AppAsset extends \yii\web\AssetBundle
{
    public $basePath = '@webroot';
    public $baseUrl = '@web';
    public $css = ['lib/travela/css/bootstrap.min.css', 'lib/travela/css/style.css', 'lib/leaflet/leaflet.css', 'lib/cluster/dist/MarkerCluster.css', 'lib/cluster/dist/MarkerCluster.Default.css', 'css/app.css'];
    public $js = ['lib/travela/bootstrap.js', 'lib/leaflet/leaflet.js', 'lib/cluster/dist/leaflet.markercluster.js', 'js/nature.js', 'js/main.js'];
}
