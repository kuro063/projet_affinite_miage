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
    description: 'Add a short description for your command',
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
            ["Renard29", "2020-05-12", "Brest", "Amateur de promenades nocturnes et de caches-caches en forêt."],
            ["Hibou35", "2019-11-03", "Rennes", "Passionné d'observation nocturne et de siestes en hauteur."],
            ["Loutre29", "2021-02-18", "Brest", "Adore nager dans la rade, glisser sur la boue et casser des coquillages."],
            ["Blairot29", "2018-08-21", "Quimper", "Casanière, fan de terriers confortables et de racines sauvages."],
            ["Mouette56", "2022-04-10", "Vannes", "Chasseuse de frites sur le port et experte en vol plané."],
            ["Hermine35", "2021-09-15", "Saint-Malo", "Énergique, rapide et toujours en train de surveiller son territoire."],
            ["Phoque22", "2017-01-28", "Perros-Guirec", "Adeptes des bains de soleil sur les rochers de granit rose."],
            ["Ecureuil35", "2023-03-05", "Betton", "Collectionneur compulsif de noisettes et acrobate dans les chênes."],
            ["Cormoran56", "2019-07-19", "Lorient", "Plongeur professionnel et adepte du séchage d'ailes au soleil."],
            ["Herisson22", "2022-10-30", "Saint-Brieuc", "Timide le jour, grand explorateur de jardins et amateur d'escargots la nuit."],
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
            dump($profil->getId());
        }

        $this->em->flush();
        dump($profil->getId());

        $output->writeln("Profils enregistrés.");

        return Command::SUCCESS;
    }

}
