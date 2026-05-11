import { useState, useEffect } from 'react';
import {
  DndContext,
  closestCenter,
  KeyboardSensor,
  PointerSensor,
  useSensor,
  useSensors,
  type DragEndEvent,
} from '@dnd-kit/core';
import {
  SortableContext,
  verticalListSortingStrategy,
  arrayMove,
  sortableKeyboardCoordinates,
} from '@dnd-kit/sortable';
import type { Task } from '../../types';
import { useReorder } from '../../hooks/useReorder';
import TaskItem from './TaskItem';
import ConflictWarning from './ConflictWarning';

interface Props {
  listId: number;
  tasks: Task[];
  orderVersion: number;
  onToggleComplete: (task: Task) => void;
  onEdit: (task: Task) => void;
  onDelete: (taskId: number) => void;
}

export default function DraggableTaskList({
  listId,
  tasks,
  orderVersion,
  onToggleComplete,
  onEdit,
  onDelete,
}: Props) {
  const [localTasks, setLocalTasks] = useState(tasks);
  const { mutate: reorder, conflictData, dismissConflict } = useReorder(listId);

  useEffect(() => {
    setLocalTasks(tasks);
  }, [tasks]);

  const sensors = useSensors(
    useSensor(PointerSensor, { activationConstraint: { distance: 5 } }),
    useSensor(KeyboardSensor, { coordinateGetter: sortableKeyboardCoordinates }),
  );

  const handleDragEnd = (event: DragEndEvent) => {
    const { active, over } = event;
    if (!over || active.id === over.id) return;

    const oldIndex = localTasks.findIndex((t) => t.id === active.id);
    const newIndex = localTasks.findIndex((t) => t.id === over.id);
    const reordered = arrayMove(localTasks, oldIndex, newIndex);

    setLocalTasks(reordered);

    reorder({
      ordered_task_ids: reordered.map((t) => t.id),
      order_version: orderVersion,
    });
  };

  if (localTasks.length === 0) {
    return <p className="text-center text-gray-400 py-8">No tasks yet. Add one above!</p>;
  }

  return (
    <>
      <DndContext sensors={sensors} collisionDetection={closestCenter} onDragEnd={handleDragEnd}>
        <SortableContext items={localTasks.map((t) => t.id)} strategy={verticalListSortingStrategy}>
          <div className="space-y-2">
            {localTasks.map((task) => (
              <TaskItem
                key={task.id}
                task={task}
                onToggleComplete={onToggleComplete}
                onEdit={onEdit}
                onDelete={onDelete}
              />
            ))}
          </div>
        </SortableContext>
      </DndContext>
      {conflictData && (
        <ConflictWarning message={conflictData.message} onDismiss={dismissConflict} />
      )}
    </>
  );
}
