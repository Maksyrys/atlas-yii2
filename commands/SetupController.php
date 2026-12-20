<?php

namespace app\commands;

use Yii;
use app\models\AppUser;
use app\models\Attraction;
use app\models\AttractionPhoto;
use app\models\Region;
use app\models\Category;
use app\models\Favorite;

class SetupController extends \yii\console\Controller
{
    public function actionIndex()
    {
        $root = Yii::getAlias('@app');
        foreach (['runtime', 'web/uploads', 'web/assets'] as $d) {
            \yii\helpers\FileHelper::createDirectory("$root/$d");
        }
        $key = "$root/runtime/cookie.key";
        if (!is_file($key)) {
            file_put_contents($key, bin2hex(random_bytes(32)), LOCK_EX);
        }
        $db = Yii::$app->db;
        $db->transaction(function ($db) use ($root) {
            if (!$db->getTableSchema('app_user', true)) {
                $db->getMasterPdo()->exec(file_get_contents("$root/db/schema.sql"));
                $db->schema->refresh();
            }
            if (AppUser::find()->exists()) {
                $this->stdout("База уже заполнена.\n");
                return;
            }
            $users = [];
            foreach (['admin', 'user'] as $role) {
                $u = new AppUser();
                $u->email = $role . '@atlas.test';
                $u->setPassword(getenv(strtoupper($role) . '_PASSWORD') ?: ($role === 'admin' ? 'AtlasAdmin!2026' : 'AtlasGuest!2026'));
                $u->role = $role;
                $u->is_active = true;
                $this->insert($u);
                $users[$role] = $u->id;
            }
            $first = null;
            foreach (require "$root/db/places.php" as [$name,$slug,$region,$cat,$lat,$lon,$desc,$cover,$photos,$status]) {
                $m = new Attraction();
                $m->name = $name;
                $m->slug = $slug;
                $m->region_id = Region::findOne(['slug' => $region])->id;
                $m->category_id = Category::findOne(['slug' => $cat])->id;
                $m->latitude = $lat;
                $m->longitude = $lon;
                $m->description = $desc;
                $m->preview_path = "/img/$cover.jpg";
                $m->status = $status;
                $m->author_id = $users[$status === 'published' ? 'admin' : 'user'];
                $this->insert($m);
                $first ??= $m->id;
                $i = 0;
                foreach ($photos as $key => $caption) {
                    $p = new AttractionPhoto();
                    $p->attraction_id = $m->id;
                    $p->file_path = "/img/$key.jpg";
                    $p->alt_text = $caption;
                    $p->sort_order = ++$i;
                    $this->insert($p);
                }
            }
            $f = new Favorite();
            $f->user_id = $users['user'];
            $f->attraction_id = $first;
            $this->insert($f);
            $this->stdout("Справочники, карточки и две учебные учётные записи созданы.\n");
        });
    }

    private function insert($row)
    {
        if (!$row->save()) {
            throw new \RuntimeException(implode(' ', $row->firstErrors));
        }
    }
}
