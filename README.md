# 🚀 LivraGo - Plateforme de Livraison au Gabon

Guide d'installation et de démarrage rapide du projet Laravel.

## 📋 Prérequis

Avant de commencer, assurez-vous d'avoir installé :

- **PHP** >= 8.2
- **Composer** >= 2.0
- **MySQL** >= 8.0
- **Node.js** >= 18.0
- **NPM** ou **Yarn**
- **Git**

## 🚀 Installation pas à pas

### 1. Cloner le projet

```bash
git clone https://github.com/votre-username/livrago.git
cd livrago

composer install

npm install

cp .env.example .env

php artisan key:generate

php artisan storage:link

php artisan migrate

php artisan db:seed

 php artisan shield:generate --all --ignore-existing-policies


npm run build
#  ou en développement :
npm run dev


php artisan serve


# Accès par défaut
## Administrateur (Filament)
text
Email: admin@livrago.ga
Mot de passe: admin123


