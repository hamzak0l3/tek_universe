<?php

namespace App\Command;

use App\Entity\Categorie;
use App\Entity\Produit;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Console\Question\ConfirmationQuestion;

#[AsCommand(
    name: 'app:seed-products',
    description: 'Remplit la base de données avec des produits électroniques réalistes',
)]
class SeedProductsCommand extends Command
{
    private EntityManagerInterface $entityManager;
    private array $categories = [];

    public function __construct(EntityManagerInterface $entityManager)
    {
        parent::__construct();
        $this->entityManager = $entityManager;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $io->title('🛒 Remplissage de la base de données - Tek Universe');

        // Demander confirmation avant de supprimer les données existantes
        $helper = $this->getHelper('question');
        $question = new ConfirmationQuestion(
            '⚠️  Cette commande va supprimer tous les produits et catégories existants. Continuer ? (y/N) ',
            false
        );

        if (!$helper->ask($input, $output, $question)) {
            $io->warning('Opération annulée.');
            return Command::SUCCESS;
        }

        $io->section('🗑️  Nettoyage des données existantes...');
        $this->cleanDatabase($io);

        $io->section('📁 Création des catégories...');
        $this->createCategories($io);

        $io->section('📦 Création des produits...');
        $this->createProducts($io);

        $io->success('✅ Base de données remplie avec succès !');
        
        // Afficher un résumé
        $categoriesCount = $this->entityManager->getRepository(Categorie::class)->count([]);
        $produitsCount = $this->entityManager->getRepository(Produit::class)->count([]);
        $promosCount = $this->entityManager->getRepository(Produit::class)->count(['isPromo' => true]);

        $io->table(
            ['Statistiques', 'Nombre'],
            [
                ['Catégories créées', $categoriesCount],
                ['Produits créés', $produitsCount],
                ['Produits en promo', $promosCount],
            ]
        );

        $io->note('Vous pouvez maintenant accéder au site pour voir les produits !');

        return Command::SUCCESS;
    }

    private function cleanDatabase(SymfonyStyle $io): void
    {
        // Supprimer tous les produits
        $produits = $this->entityManager->getRepository(Produit::class)->findAll();
        foreach ($produits as $produit) {
            $this->entityManager->remove($produit);
        }

        // Supprimer toutes les catégories
        $categories = $this->entityManager->getRepository(Categorie::class)->findAll();
        foreach ($categories as $categorie) {
            $this->entityManager->remove($categorie);
        }

        $this->entityManager->flush();
        $io->text('✓ Données existantes supprimées');
    }

    private function createCategories(SymfonyStyle $io): void
    {
        // Catégories principales
        $informatique = new Categorie();
        $informatique->setNom('Informatique');
        $informatique->setDescription('Ordinateurs, PC portables et périphériques informatiques');
        $this->entityManager->persist($informatique);
        $this->categories['informatique'] = $informatique;

        $smartphonesTablets = new Categorie();
        $smartphonesTablets->setNom('Smartphones & Tablettes');
        $smartphonesTablets->setDescription('Smartphones et tablettes de toutes marques');
        $this->entityManager->persist($smartphonesTablets);
        $this->categories['smartphones_tablettes'] = $smartphonesTablets;

        $tvAudio = new Categorie();
        $tvAudio->setNom('TV & Audio');
        $tvAudio->setDescription('Télévisions, systèmes audio et home cinéma');
        $this->entityManager->persist($tvAudio);
        $this->categories['tv_audio'] = $tvAudio;

        $accessoires = new Categorie();
        $accessoires->setNom('Accessoires');
        $accessoires->setDescription('Accessoires informatiques et gaming');
        $this->entityManager->persist($accessoires);
        $this->categories['accessoires'] = $accessoires;

        // Sous-catégories Informatique
        $pcPortables = new Categorie();
        $pcPortables->setNom('PC Portables');
        $pcPortables->setDescription('Ordinateurs portables pour tous les usages');
        $pcPortables->setParent($informatique);
        $this->entityManager->persist($pcPortables);
        $this->categories['pc_portables'] = $pcPortables;

        $pcDesktop = new Categorie();
        $pcDesktop->setNom('PC de Bureau');
        $pcDesktop->setDescription('Ordinateurs de bureau et stations de travail');
        $pcDesktop->setParent($informatique);
        $this->entityManager->persist($pcDesktop);
        $this->categories['pc_desktop'] = $pcDesktop;

        // Sous-catégories Smartphones & Tablettes
        $smartphones = new Categorie();
        $smartphones->setNom('Smartphones');
        $smartphones->setDescription('Smartphones dernière génération');
        $smartphones->setParent($smartphonesTablets);
        $this->entityManager->persist($smartphones);
        $this->categories['smartphones'] = $smartphones;

        $tablettes = new Categorie();
        $tablettes->setNom('Tablettes');
        $tablettes->setDescription('Tablettes tactiles pour tous les usages');
        $tablettes->setParent($smartphonesTablets);
        $this->entityManager->persist($tablettes);
        $this->categories['tablettes'] = $tablettes;

        // Sous-catégorie TV
        $televiseurs = new Categorie();
        $televiseurs->setNom('Téléviseurs');
        $televiseurs->setDescription('Smart TV 4K et OLED');
        $televiseurs->setParent($tvAudio);
        $this->entityManager->persist($televiseurs);
        $this->categories['televiseurs'] = $televiseurs;

        $this->entityManager->flush();
        $io->text('✓ ' . count($this->categories) . ' catégories créées');
    }

    private function createProducts(SymfonyStyle $io): void
    {
        $products = [
            // PC Portables (12 produits)
            [
                'nom' => 'PC Portable ASUS VivoBook 15 X515KA Celeron N4500 4 Go 256 Go SSD Silver',
                'reference' => 'ASUS-VB15-X515KA-2025',
                'marque' => 'ASUS',
                'description' => 'PC portable compact avec processeur Intel Celeron N4500, 4 Go de RAM et SSD de 256 Go. Idéal pour la bureautique et la navigation web. Design élégant en coloris silver.',
                'prixHT' => '416.67',
                'tva' => '20.00',
                'stock' => 15,
                'stockReserve' => 0,
                'etat' => 'disponible',
                'categorie' => 'pc_portables',
                'image' => 'pc-portable-asus-vivobook-15-x515ka-celeron-n4500-4-go-256-go-ssd-silver.jpg',
                'isPromo' => false,
            ],
            [
                'nom' => 'PC Portable Dell Latitude 3450 i5-1335U 8 Go 512 Go SSD Gris',
                'reference' => 'DELL-LAT-3450-2025',
                'marque' => 'Dell',
                'description' => 'Ordinateur portable professionnel Dell Latitude avec processeur Intel Core i5-1335U de 13e génération, 8 Go de RAM et SSD 512 Go. Parfait pour le travail quotidien et le multitâche.',
                'prixHT' => '833.33',
                'tva' => '20.00',
                'stock' => 12,
                'stockReserve' => 2,
                'etat' => 'disponible',
                'categorie' => 'pc_portables',
                'image' => 'pc-portable-dell-latitude-3450-i5-1335u-8-go-512-go-ssd-gris.jpg',
                'isPromo' => true,
                'promoPrice' => '750.00',
            ],
            [
                'nom' => 'PC Portable Dell Vostro 3530 i3-1305U 16 Go 512 Go SSD Windows 11 Pro Noir',
                'reference' => 'DELL-VOSTRO-3530-2025',
                'marque' => 'Dell',
                'description' => 'PC portable Dell Vostro avec Intel Core i3-1305U, 16 Go de RAM et 512 Go SSD. Livré avec Windows 11 Pro pour les professionnels. Design sobre et élégant en noir.',
                'prixHT' => '625.00',
                'tva' => '20.00',
                'stock' => 20,
                'stockReserve' => 1,
                'etat' => 'disponible',
                'categorie' => 'pc_portables',
                'image' => 'pc-portable-dell-vostro-3530-i3-1305u-16-go-512-go-ssd-windows-11-pro-noir.png',
                'isPromo' => false,
            ],
            [
                'nom' => 'PC Portable Gamer ASUS TUF Gaming F16 2025 i7-13620H RTX 4050 6G 8 Go DDR5 512 Go SSD Windows 11 Gris',
                'reference' => 'ASUS-TUF-F16-2025',
                'marque' => 'ASUS',
                'description' => 'PC portable gaming puissant avec Intel Core i7-13620H, NVIDIA GeForce RTX 4050 6 Go, 8 Go DDR5 et SSD 512 Go. Écran 16 pouces, parfait pour les jeux AAA et le streaming.',
                'prixHT' => '1250.00',
                'tva' => '20.00',
                'stock' => 8,
                'stockReserve' => 0,
                'etat' => 'disponible',
                'categorie' => 'pc_portables',
                'image' => 'pc-portable-gamer-asus-tuf-gaming-f16-2025-i7-13620h-rtx-4050-6g-8-go-ddr5-512-go-ssd-windows-11-gris.png',
                'isPromo' => true,
                'promoPrice' => '1099.00',
            ],
            [
                'nom' => 'PC Portable Gamer MSI Thin 15 B13U i5-13420H RTX 2050 4G 16 Go 512 Go SSD Gris Cosmos',
                'reference' => 'MSI-THIN15-B13U-2025',
                'marque' => 'MSI',
                'description' => 'Laptop gaming MSI avec Intel Core i5-13420H et carte graphique RTX 2050 4 Go. 16 Go de RAM pour un multitâche fluide. Design fin et léger en gris cosmos.',
                'prixHT' => '916.67',
                'tva' => '20.00',
                'stock' => 10,
                'stockReserve' => 0,
                'etat' => 'disponible',
                'categorie' => 'pc_portables',
                'image' => 'pc-portable-gamer-msi-thin-15-b13u-i5-13420h-rtx-2050-4g-16-go-512-go-ssd-gris-cosmos-.png',
                'isPromo' => false,
            ],
            [
                'nom' => 'PC Portable GIGABYTE G6KF i7-13620H RTX 4060 8G 16 Go DDR5 1 To SSD Windows 11 Pro Noir',
                'reference' => 'GIGABYTE-G6KF-2025',
                'marque' => 'GIGABYTE',
                'description' => 'PC gamer haut de gamme GIGABYTE avec i7-13620H, RTX 4060 8 Go, 16 Go DDR5 et énorme SSD de 1 To. Windows 11 Pro préinstallé. Performance maximale pour gaming et création de contenu.',
                'prixHT' => '1583.33',
                'tva' => '20.00',
                'stock' => 6,
                'stockReserve' => 1,
                'etat' => 'disponible',
                'categorie' => 'pc_portables',
                'image' => 'pc-portable-gigabyte-g6kf-i7-13620h-rtx-4060-8g-16-go-ddr5-1-to-ssd-windows-11-pro-noir.png',
                'isPromo' => false,
            ],
            [
                'nom' => 'PC Portable HP 15 fd0421nk N100 4 Go 256 Go SSD Noir',
                'reference' => 'HP-15-FD0421NK-2025',
                'marque' => 'HP',
                'description' => 'PC portable HP économique avec processeur N100, 4 Go de RAM et 256 Go SSD. Parfait pour les étudiants et usage bureautique léger. Excellent rapport qualité-prix.',
                'prixHT' => '333.33',
                'tva' => '20.00',
                'stock' => 25,
                'stockReserve' => 0,
                'etat' => 'disponible',
                'categorie' => 'pc_portables',
                'image' => 'pc-portable-hp-15-fd0421nk-n100-4-go-256-go-ssd-noir.jpg',
                'isPromo' => true,
                'promoPrice' => '299.00',
            ],
            [
                'nom' => 'PC Portable HP 15 fd0438nk i3-1315U 16 Go 512 Go SSD Noir',
                'reference' => 'HP-15-FD0438NK-2025',
                'marque' => 'HP',
                'description' => 'PC portable HP avec Intel Core i3-1315U, généreuse RAM de 16 Go et SSD 512 Go. Idéal pour le multitâche et la productivité. Design sobre en noir mat.',
                'prixHT' => '541.67',
                'tva' => '20.00',
                'stock' => 18,
                'stockReserve' => 2,
                'etat' => 'disponible',
                'categorie' => 'pc_portables',
                'image' => 'pc-portable-hp-15-fd0438nk-i3-1315u-16-go-512-go-ssd-noir.png',
                'isPromo' => false,
            ],
            [
                'nom' => 'PC Portable Lenovo IdeaPad 1 15IJL7 Celeron N4500 8 Go 256 Go SSD Bleu',
                'reference' => 'LENOVO-IP1-15IJL7-2025',
                'marque' => 'Lenovo',
                'description' => 'Lenovo IdeaPad compact avec Celeron N4500, 8 Go RAM et 256 Go SSD. Design moderne en bleu, parfait pour les étudiants et la navigation quotidienne.',
                'prixHT' => '375.00',
                'tva' => '20.00',
                'stock' => 22,
                'stockReserve' => 0,
                'etat' => 'disponible',
                'categorie' => 'pc_portables',
                'image' => 'pc-portable-lenovo-ideapad-1-15ijl7-celeron-n4500-8-go-256-go-ssd-bleu.png',
                'isPromo' => false,
            ],
            [
                'nom' => 'PC Portable Lenovo ThinkBook 14 G8 IAL Ultra 5 225U 16 Go DDR5 512 Go SSD Gris avec Sacoche Lenovo',
                'reference' => 'LENOVO-TB14-G8-2025',
                'marque' => 'Lenovo',
                'description' => 'Ultrabook professionnel Lenovo ThinkBook avec processeur Intel Ultra 5 225U dernière génération, 16 Go DDR5 et SSD 512 Go. Livré avec sacoche Lenovo premium. Ultra-léger et performant.',
                'prixHT' => '1041.67',
                'tva' => '20.00',
                'stock' => 9,
                'stockReserve' => 1,
                'etat' => 'disponible',
                'categorie' => 'pc_portables',
                'image' => 'pc-portable-lenovo-thinkbook-14-g8-ial-ultra-5-225u-16-go-ddr5-512-go-ssd-gris-avec-sacoche-lenovo.jpg',
                'isPromo' => true,
                'promoPrice' => '929.00',
            ],

            // PC Desktop (2 produits)
            [
                'nom' => 'PC de Bureau All-in-One Dell i5-1334U 32 Go DDR5 512 Go SSD Blanc Windows 11 Pro',
                'reference' => 'DELL-AIO-1334U-2025',
                'marque' => 'Dell',
                'description' => 'PC All-in-One Dell avec écran intégré, processeur i5-1334U, 32 Go DDR5 et SSD 512 Go. Design épuré en blanc, Windows 11 Pro. Parfait pour le bureau moderne.',
                'prixHT' => '1166.67',
                'tva' => '20.00',
                'stock' => 7,
                'stockReserve' => 0,
                'etat' => 'disponible',
                'categorie' => 'pc_desktop',
                'image' => 'pc-de-bureau-all-in-one-dell-i5-1334u-32-go-ddr5-512-go-ssd-blanc-windows-11-pro.png',
                'isPromo' => false,
            ],
            [
                'nom' => 'Station de Travail Tour Dell Precision 3680 i9-14900K NVIDIA RTX 2000 Ada 16G 32 Go DDR5 1 To Windows 11 Pro',
                'reference' => 'DELL-PREC-3680-2025',
                'marque' => 'Dell',
                'description' => 'Workstation professionnelle Dell Precision avec i9-14900K, carte graphique NVIDIA RTX 2000 Ada 16 Go, 32 Go DDR5 et 1 To SSD. Pour CAO, rendu 3D et montage vidéo professionnel.',
                'prixHT' => '2916.67',
                'tva' => '20.00',
                'stock' => 4,
                'stockReserve' => 1,
                'etat' => 'disponible',
                'categorie' => 'pc_desktop',
                'image' => 'station-de-travail-tour-dell-precision-3680-i9-14900k-nvidia-rtx-2000-ada-16g-32-go-ddr5-1-to-windows-11-pro.png',
                'isPromo' => false,
            ],

            // Smartphones (3 produits)
            [
                'nom' => 'Smartphone Apple iPhone 15 5G 6 Go 128 Go Bleu',
                'reference' => 'APPLE-IP15-128-2025',
                'marque' => 'Apple',
                'description' => 'iPhone 15 avec puce A16 Bionic, écran Super Retina XDR 6.1", appareil photo 48 MP, 5G. Coloris bleu élégant. iOS 17 préinstallé.',
                'prixHT' => '749.17',
                'tva' => '20.00',
                'stock' => 30,
                'stockReserve' => 3,
                'etat' => 'disponible',
                'categorie' => 'smartphones',
                'image' => 'smartphone-apple-iphone-15-5g-6-go-128-go-bleu.png',
                'isPromo' => false,
            ],
            [
                'nom' => 'Smartphone Apple iPhone 17 256 Go Bleu',
                'reference' => 'APPLE-IP17-256-2026',
                'marque' => 'Apple',
                'description' => 'Tout nouveau iPhone 17 avec puce A18, écran ProMotion 120Hz, appareil photo révolutionnaire 52 MP, 256 Go de stockage. Design premium en bleu titane.',
                'prixHT' => '1041.67',
                'tva' => '20.00',
                'stock' => 15,
                'stockReserve' => 2,
                'etat' => 'disponible',
                'categorie' => 'smartphones',
                'image' => 'apple-iphone-17-256-go-bleu.png',
                'isPromo' => true,
                'promoPrice' => '949.00',
            ],
            [
                'nom' => 'Smartphone Samsung Galaxy S24 Ultra 5G 12 Go 256 Go Violet',
                'reference' => 'SAMSUNG-S24U-256-2025',
                'marque' => 'Samsung',
                'description' => 'Samsung Galaxy S24 Ultra avec processeur Snapdragon 8 Gen 3, écran Dynamic AMOLED 6.8" 120Hz, S Pen intégré, quadruple caméra 200 MP. Flagship absolu en violet.',
                'prixHT' => '1083.33',
                'tva' => '20.00',
                'stock' => 12,
                'stockReserve' => 1,
                'etat' => 'disponible',
                'categorie' => 'smartphones',
                'image' => 'smartphone-samsung-galaxy-s24-ultra-5g-12-go-256-go-violet.png',
                'isPromo' => false,
            ],
            [
                'nom' => 'Smartphone Xiaomi Redmi Note 14 Pro 5G 12 Go 512 Go Bleu',
                'reference' => 'XIAOMI-RN14P-512-2025',
                'marque' => 'Xiaomi',
                'description' => 'Redmi Note 14 Pro avec MediaTek Dimensity 7300, écran AMOLED 6.67" 120Hz, triple caméra 200 MP, batterie 5000 mAh avec charge rapide 67W. Excellent rapport qualité-prix.',
                'prixHT' => '458.33',
                'tva' => '20.00',
                'stock' => 40,
                'stockReserve' => 0,
                'etat' => 'disponible',
                'categorie' => 'smartphones',
                'image' => 'smartphone-xiaomi-redmi-note-14-pro-5g-12-go-512-go-bleu.jpg',
                'isPromo' => false,
            ],

            // Tablettes (4 produits)
            [
                'nom' => 'Apple iPad Air 13 128Go WiFi Starlight',
                'reference' => 'APPLE-IPADAIR13-128-2025',
                'marque' => 'Apple',
                'description' => 'iPad Air 13 pouces avec puce M2, écran Liquid Retina, 128 Go de stockage. Coloris Starlight élégant. Compatible Apple Pencil et Magic Keyboard.',
                'prixHT' => '749.17',
                'tva' => '20.00',
                'stock' => 14,
                'stockReserve' => 0,
                'etat' => 'disponible',
                'categorie' => 'tablettes',
                'image' => 'apple-ipad-air-13-128go-wifi-starlight.png',
                'isPromo' => false,
            ],
            [
                'nom' => 'Apple iPad Air 2025 11 8 Go 128 Go Wi-Fi Bleu',
                'reference' => 'APPLE-IPADAIR11-128-2025',
                'marque' => 'Apple',
                'description' => 'iPad Air 11 pouces 2025 avec puce M2, 8 Go de RAM, écran Liquid Retina ProMotion. Coloris bleu moderne. Polyvalent et puissant.',
                'prixHT' => '625.00',
                'tva' => '20.00',
                'stock' => 18,
                'stockReserve' => 1,
                'etat' => 'disponible',
                'categorie' => 'tablettes',
                'image' => 'apple-ipad-air-2025-11-8-go-128-go-wi-fi-bleu.png',
                'isPromo' => true,
                'promoPrice' => '549.00',
            ],
            [
                'nom' => 'Tablette Samsung Galaxy S10 Ultra 14.6 16 Go 1 To Gris',
                'reference' => 'SAMSUNG-TABS10U-1TB-2025',
                'marque' => 'Samsung',
                'description' => 'Tablette premium Samsung Galaxy Tab S10 Ultra avec écran AMOLED 14.6", processeur Snapdragon 8 Gen 3, 16 Go RAM et énorme stockage de 1 To. S Pen inclus.',
                'prixHT' => '1333.33',
                'tva' => '20.00',
                'stock' => 8,
                'stockReserve' => 0,
                'etat' => 'disponible',
                'categorie' => 'tablettes',
                'image' => 'tablette-samsung-galaxy-s10-ultra-146-16-go-1-to-gris.jpg',
                'isPromo' => false,
            ],
            [
                'nom' => 'Tablette Samsung Galaxy Tab S10 FE Plus 13.1 8G 128GB Gris',
                'reference' => 'SAMSUNG-TABS10FE-128-2025',
                'marque' => 'Samsung',
                'description' => 'Galaxy Tab S10 FE Plus avec écran 13.1", 8 Go RAM et 128 Go stockage. Alternative abordable avec S Pen. Parfait pour la productivité et le divertissement.',
                'prixHT' => '458.33',
                'tva' => '20.00',
                'stock' => 20,
                'stockReserve' => 0,
                'etat' => 'disponible',
                'categorie' => 'tablettes',
                'image' => 'tablette-samsung-galaxy-tab-s10-fe-plus-131-8g128gb-gris.png',
                'isPromo' => false,
            ],

            // Téléviseurs (3 produits)
            [
                'nom' => 'TV Samsung 55" Smart QN70FAU Neo QLED 4K 2025',
                'reference' => 'SAMSUNG-QN70FAU-55-2025',
                'marque' => 'Samsung',
                'description' => 'Smart TV Samsung 55 pouces Neo QLED 4K avec technologie Quantum HDR, processeur Neural Quantum, 120Hz. Tizen OS avec toutes les apps streaming. Gaming Hub intégré.',
                'prixHT' => '875.00',
                'tva' => '20.00',
                'stock' => 10,
                'stockReserve' => 0,
                'etat' => 'disponible',
                'categorie' => 'televiseurs',
                'image' => 'tv-samsung-55-smart-qn70fau-neo-qled-4k-2025-w.jpg',
                'isPromo' => false,
            ],
            [
                'nom' => 'TV Samsung 75" Crystal UHD U8000F 4K Smart TV',
                'reference' => 'SAMSUNG-U8000F-75-2025',
                'marque' => 'Samsung',
                'description' => 'Grande TV Samsung 75 pouces Crystal UHD 4K, processeur Crystal 4K, HDR10+, Smart TV Tizen. Immersion totale avec écran géant pour le cinéma maison.',
                'prixHT' => '1208.33',
                'tva' => '20.00',
                'stock' => 6,
                'stockReserve' => 1,
                'etat' => 'disponible',
                'categorie' => 'televiseurs',
                'image' => 'tv-samsung-75-crystal-uhd-u8000f-4k-smart-tv-1.jpg',
                'isPromo' => true,
                'promoPrice' => '1099.00',
            ],
            [
                'nom' => 'TV LG 65" NanoCell Nano80 4K Smart TV 65NANO80T6A',
                'reference' => 'LG-NANO80-65-2025',
                'marque' => 'LG',
                'description' => 'TV LG 65 pouces avec technologie NanoCell pour des couleurs pures, processeur α5 Gen7, webOS 24, HDR10 Pro, idéal pour le sport et le gaming.',
                'prixHT' => '791.67',
                'tva' => '20.00',
                'stock' => 8,
                'stockReserve' => 0,
                'etat' => 'disponible',
                'categorie' => 'televiseurs',
                'image' => 'tv_lg_65_nanocell_nano80_4k_smart_tv_65nano80t6a_-10.jpg',
                'isPromo' => false,
            ],

            // Accessoires (3 produits)
            [
                'nom' => 'Casque Micro Gaming Razer BlackShark V2 X Blanc',
                'reference' => 'RAZER-BSV2X-WHT-2025',
                'marque' => 'Razer',
                'description' => 'Casque gaming Razer BlackShark V2 X avec son surround 7.1, drivers Triforce 50mm, micro détachable. Confort premium pour longues sessions. Coloris blanc.',
                'prixHT' => '54.17',
                'tva' => '20.00',
                'stock' => 35,
                'stockReserve' => 0,
                'etat' => 'disponible',
                'categorie' => 'accessoires',
                'image' => 'casque-micro-gaming-razer-blackshark-v2-x-blanc.png',
                'isPromo' => false,
            ],
            [
                'nom' => 'Clavier Gamer Mécanique Aqirys Mira 100% Anti-Ghosting RGB Blanc',
                'reference' => 'AQIRYS-MIRA-RGB-2025',
                'marque' => 'Aqirys',
                'description' => 'Clavier mécanique gaming 100% avec switches mécaniques, anti-ghosting complet, rétroéclairage RGB personnalisable. Design blanc premium. Compatible PC.',
                'prixHT' => '62.50',
                'tva' => '20.00',
                'stock' => 28,
                'stockReserve' => 0,
                'etat' => 'disponible',
                'categorie' => 'accessoires',
                'image' => 'clavier-gamer-mecanique-aqirys-mira-100-anti-ghosting-rgb-blanc.png',
                'isPromo' => false,
            ],
            [
                'nom' => 'Sac à Dos Moderne Lenovo Gaming 16" Noir',
                'reference' => 'LENOVO-BACKPACK-16-2025',
                'marque' => 'Lenovo',
                'description' => 'Sac à dos gaming Lenovo pour PC portable jusqu\'à 16 pouces. Multiple compartiments, protection renforcée, design moderne en noir. Confortable et résistant.',
                'prixHT' => '37.50',
                'tva' => '20.00',
                'stock' => 50,
                'stockReserve' => 0,
                'etat' => 'disponible',
                'categorie' => 'accessoires',
                'image' => 'sac-a-dos-moderne-lenovo-gaming-16-noir.png',
                'isPromo' => false,
            ],
        ];

        $progressBar = $io->createProgressBar(count($products));
        $progressBar->start();

        foreach ($products as $productData) {
            $product = new Produit();
            $product->setNom($productData['nom']);
            $product->setReference($productData['reference']);
            $product->setMarque($productData['marque']);
            $product->setDescription($productData['description']);
            $product->setPrixHT($productData['prixHT']);
            $product->setTva($productData['tva']);
            $product->setStock($productData['stock']);
            $product->setStockReserve($productData['stockReserve']);
            $product->setEtat($productData['etat']);
            $product->setImage($productData['image']);
            $product->setIsPromo($productData['isPromo']);
            
            if (isset($productData['promoPrice'])) {
                $product->setPromoPrice($productData['promoPrice']);
            }

            // Associer la catégorie
            $categorie = $this->categories[$productData['categorie']];
            $product->setCategorie($categorie);

            $this->entityManager->persist($product);
            $progressBar->advance();
        }

        $this->entityManager->flush();
        $progressBar->finish();
        $io->newLine(2);
        $io->text('✓ ' . count($products) . ' produits créés');
    }
}
