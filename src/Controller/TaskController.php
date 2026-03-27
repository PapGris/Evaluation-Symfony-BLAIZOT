<?php

namespace App\Controller;

use App\Entity\Task;
use App\Repository\TaskRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Serializer\SerializerInterface;
use OpenApi\Attributes as OA;

class TaskController extends AbstractController
{
    #[OA\Get(path: '/api/tasks', summary: 'Récupérer toutes les tâches')]
    #[OA\Response(response: 200, description: 'Liste des tâches')]
    #[OA\Tag(name: 'Tasks')]
    #[Route('/api/tasks', name: 'app_task_list', methods: ['GET'])]
    public function list(TaskRepository $taskRepository): JsonResponse
    {
        $tasks = $taskRepository->findAll();
        return $this->json($tasks, 200, [], ['groups' => 'task:read']);
    }

    #[OA\Get(path: '/api/tasks/{id}', summary: 'Récupérer une tâche par ID')]
    #[OA\Tag(name: 'Tasks')]
    #[Route('/api/tasks/{id}', name: 'app_task_show', methods: ['GET'])]
    public function show(int $id, TaskRepository $taskRepository): JsonResponse
    {
        $task = $taskRepository->find($id);
        if (!$task) {
            return $this->json(['message' => 'Tâche non trouvée'], 404);
        }
        return $this->json($task, 200, [], ['groups' => 'task:read']);
    }

    #[OA\Post(path: '/api/tasks', summary: 'Ajouter une nouvelle tâche')]
    #[OA\Tag(name: 'Tasks')]
    #[OA\Security(name: 'bearerAuth')]
    #[Route('/api/tasks', name: 'app_task_create', methods: ['POST'])]
    public function create(Request $request, SerializerInterface $serializer, EntityManagerInterface $em): JsonResponse
    {
        $task = $serializer->deserialize($request->getContent(), Task::class, 'json');

        $task->setUser($this->getUser());
        $task->setCreatedAt(new \DateTimeImmutable());

        if (!$task->getStatus()) {
            $task->setStatus('todo');
        }

        $em->persist($task);
        $em->flush();

        return $this->json($task, 201, [], ['groups' => 'task:read']);
    }

    #[OA\Put(path: '/api/tasks/{id}', summary: 'Modifier une tâche existante')]
    #[OA\Tag(name: 'Tasks')]
    #[OA\Security(name: 'bearerAuth')]
    #[Route('/api/tasks/{id}', name: 'app_task_update', methods: ['PUT'])]
    public function update(int $id, Request $request, TaskRepository $repository, EntityManagerInterface $em, SerializerInterface $serializer): JsonResponse
    {
        $task = $repository->find($id);
        if (!$task) {
            return $this->json(['message' => 'Tâche non trouvée'], 404);
        }

        $serializer->deserialize($request->getContent(), Task::class, 'json', [
            'object_to_populate' => $task
        ]);

        $em->flush();
        return $this->json($task, 200, [], ['groups' => 'task:read']);
    }

    #[OA\Delete(path: '/api/tasks/{id}', summary: 'Supprimer une tâche')]
    #[OA\Tag(name: 'Tasks')]
    #[OA\Security(name: 'bearerAuth')]
    #[Route('/api/tasks/{id}', name: 'app_task_delete', methods: ['DELETE'])]
    public function delete(int $id, TaskRepository $repository, EntityManagerInterface $em): JsonResponse
    {
        $task = $repository->find($id);
        if (!$task) {
            return $this->json(['message' => 'Tâche non trouvée'], 404);
        }

        $em->remove($task);
        $em->flush();

        return $this->json(null, 204);
    }
}