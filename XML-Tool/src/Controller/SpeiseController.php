<?php

namespace App\Controller;

use App\Entity\Speise;
use App\Form\SpeiseType;
use App\Repository\SpeiseRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/speise')]
final class SpeiseController extends AbstractController
{
    #[Route(name: 'app_speise_index', methods: ['GET'])]
    public function index(SpeiseRepository $speiseRepository): Response
    {
        return $this->render('speise/index.html.twig', [
            'speises' => $speiseRepository->findAll(),
        ]);
    }

    #[Route('/new', name: 'app_speise_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $speise = new Speise();
        $form = $this->createForm(SpeiseType::class, $speise);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($speise);
            $entityManager->flush();

            return $this->redirectToRoute('app_speise_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('speise/new.html.twig', [
            'speise' => $speise,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_speise_show', methods: ['GET'])]
    public function show(Speise $speise): Response
    {
        return $this->render('speise/show.html.twig', [
            'speise' => $speise,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_speise_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Speise $speise, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(SpeiseType::class, $speise);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            return $this->redirectToRoute('app_speise_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('speise/edit.html.twig', [
            'speise' => $speise,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_speise_delete', methods: ['POST'])]
    public function delete(Request $request, Speise $speise, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$speise->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($speise);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_speise_index', [], Response::HTTP_SEE_OTHER);
    }
}
