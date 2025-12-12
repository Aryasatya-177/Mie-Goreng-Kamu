<?php
/**
 * Menu Controller
 */
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../models/Menu.php';

class MenuController {
    private $menuModel;

    public function __construct() {
        $this->menuModel = new Menu();
    }

    /**
     * Get all menu
     */
    public function getAll() {
        return $this->menuModel->getAvailable();
    }

    /**
     * Get menu by ID
     */
    public function getById($id) {
        return $this->menuModel->getById($id);
    }

    /**
     * Search menu
     */
    public function search($keyword) {
        return $this->menuModel->search($keyword);
    }

    /**
     * Get menu by category
     */
    public function getByCategory($kategori) {
        return $this->menuModel->getByCategory($kategori);
    }

    /**
     * Get all categories
     */
    public function getCategories() {
        return $this->menuModel->getCategories();
    }
}


