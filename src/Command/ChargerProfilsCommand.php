<?php

namespace App\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Doctrine\ORM\EntityManagerInterface;
use App\Entity\Profil;



#[AsCommand(
    name: 'app:charger-profils',
    description: 'Charge les profils de démonstration',
)]
class ChargerProfilsCommand extends Command
{

    public function __construct(private EntityManagerInterface $em)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('arg1', InputArgument::OPTIONAL, 'Argument description')
            ->addOption('option1', null, InputOption::VALUE_NONE, 'Option description')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $donnees = [
            ["Renard29", "1998-05-12", "Brest", "Amateur de promenades nocturnes et de caches-caches en forêt."],
            ["Hibou35", "1995-11-03", "Rennes", "Passionné d'observation nocturne et de siestes en hauteur."],
            ["Loutre29", "2000-02-18", "Brest", "Adore nager dans la rade, glisser sur la boue et casser des coquillages."],
            ["Blairot29", "1993-08-21", "Quimper", "Casanière, fan de terriers confortables et de racines sauvages."],
            ["Mouette56", "2004-04-10", "Quimper", "Chasseuse de frites sur le port et experte en vol plané."],
            ["Hermine35", "1999-09-15", "Rennes", "Énergique, rapide et toujours en train de surveiller son territoire."],
            ["Phoque22", "1988-01-28", "Brest", "Adeptes des bains de soleil sur les rochers de granit rose."],
            ["Ecureuil35", "2002-03-05", "Rennes", "Collectionneur compulsif de noisettes et acrobate dans les chênes."],
            ["Cormoran56", "1985-07-19", "Quimper", "Plongeur professionnel et adepte du séchage d'ailes au soleil."],
            ["Herisson22", "1996-10-30", "Rennes", "Timide le jour, grand explorateur de jardins et amateur d'escargots la nuit."],
            ["Lune29", "1997-06-21", "Brest", "Rêveuse, passionnée d'astronomie et de balades au bord de la mer."],
            ["Pixel35", "2001-12-02", "Rennes", "Fan de jeux vidéo, de dessin numérique et de crêpes au caramel."],
        ];

        $repo = $this->em->getRepository(Profil::class);

        foreach ($donnees as [$pseudo, $date, $ville, $description]) {
            if ($repo->findOneBy(["pseudo" => $pseudo])) {
                continue;
            }
            $profil = new Profil();
            $profil->setPseudo($pseudo);
            $profil->setDateNaissance(new \DateTimeImmutable($date));
            $profil->setVille($ville);
            $profil->setDescription($description);
            $this->em->persist($profil);
        }

        $this->em->flush();

        $output->writeln("Profils enregistrés.");

        return Command::SUCCESS;
    }

}
