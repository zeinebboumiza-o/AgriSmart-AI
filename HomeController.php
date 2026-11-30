<?php

require_once __DIR__ . '/BaseController.php';

class HomeController extends BaseController
{
    public function home(): void
    {
        $this->render('front/home', ['title' => 'AgriSmart AI : Écouter la terre. Décider mieux. Préserver demain.'], 'public');
    }
}
