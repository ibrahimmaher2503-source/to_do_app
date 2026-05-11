import { useState } from 'react';
import { useParams, Link, useNavigate } from 'react-router-dom';
import { useList, useDeleteList } from '../hooks/useLists';
import { useTasks, useCreateTask, useUpdateTask, useDeleteTask } from '../hooks/useTasks';
import { useAuth } from '../context/AuthContext';
import DraggableTaskList from '../components/tasks/DraggableTaskList';
import TaskForm from '../components/tasks/TaskForm';
import MemberList from '../components/members/MemberList';
import AddMemberModal from '../components/members/AddMemberModal';
import ActivityLog from '../components/activity/ActivityLog';
import SharedBadge from '../components/lists/SharedBadge';
import type { Task } from '../types';

export default function TodoListPage() {
  const { id } = useParams<{ id: string }>();
  const listId = Number(id);
  const navigate = useNavigate();
  const { user } = useAuth();

  const { data: list, isLoading: listLoading } = useList(listId);
  const { data: tasks = [] } = useTasks(listId);
  const createTask = useCreateTask(listId);
  const updateTask = useUpdateTask(listId);
  const deleteTask = useDeleteTask(listId);
  const deleteList = useDeleteList();

  const [showTaskForm, setShowTaskForm] = useState(false);
  const [editingTask, setEditingTask] = useState<Task | null>(null);
  const [showAddMember, setShowAddMember] = useState(false);
  const [showActivity, setShowActivity] = useState(false);

  if (listLoading) {
    return (
      <div className="flex justify-center py-12">
        <div className="animate-spin rounded-full h-8 w-8 border-b-2 border-indigo-600" />
      </div>
    );
  }

  if (!list) {
    return (
      <div className="text-center py-12">
        <p className="text-gray-500">List not found.</p>
        <Link to="/" className="text-indigo-600 hover:underline text-sm">Back to dashboard</Link>
      </div>
    );
  }

  const isOwner = user?.id === list.owner_id;

  const handleCreateTask = async (data: Partial<Task>) => {
    await createTask.mutateAsync(data);
    setShowTaskForm(false);
  };

  const handleUpdateTask = async (data: Partial<Task>) => {
    if (!editingTask) return;
    await updateTask.mutateAsync({ taskId: editingTask.id, ...data });
    setEditingTask(null);
  };

  const handleToggleComplete = (task: Task) => {
    updateTask.mutate({
      taskId: task.id,
      status: task.status === 'completed' ? 'pending' : 'completed',
    });
  };

  const handleDeleteTask = (taskId: number) => {
    if (confirm('Delete this task?')) deleteTask.mutate(taskId);
  };

  const handleDeleteList = async () => {
    if (confirm('Delete this entire list? This cannot be undone.')) {
      await deleteList.mutateAsync(list.id);
      navigate('/');
    }
  };

  return (
    <div className="flex gap-6">
      <div className="flex-1 min-w-0">
        {/* Header */}
        <div className="mb-6">
          <Link to="/" className="text-sm text-gray-500 hover:text-gray-700 mb-2 inline-block">&larr; Back</Link>
          <div className="flex items-start justify-between">
            <div>
              <div className="flex items-center gap-3">
                <h1 className="text-2xl font-bold text-gray-900">{list.title}</h1>
                {list.is_shared && <SharedBadge />}
              </div>
              {list.description && <p className="text-gray-500 mt-1">{list.description}</p>}
            </div>
            <div className="flex items-center gap-2">
              <button
                onClick={() => setShowTaskForm(true)}
                className="bg-indigo-600 text-white rounded-lg px-4 py-2 text-sm font-medium hover:bg-indigo-700"
              >
                + Add Task
              </button>
              {isOwner && (
                <button
                  onClick={handleDeleteList}
                  className="text-sm text-red-500 hover:text-red-700 px-3 py-2"
                >
                  Delete List
                </button>
              )}
            </div>
          </div>
        </div>

        {/* Task List */}
        <DraggableTaskList
          listId={list.id}
          tasks={tasks}
          orderVersion={list.order_version}
          onToggleComplete={handleToggleComplete}
          onEdit={(t) => setEditingTask(t)}
          onDelete={handleDeleteTask}
        />

        {/* Activity toggle */}
        <div className="mt-6">
          <button
            onClick={() => setShowActivity(!showActivity)}
            className="text-sm text-gray-500 hover:text-gray-700"
          >
            {showActivity ? 'Hide Activity' : 'Show Activity Log'}
          </button>
          {showActivity && (
            <div className="mt-3 bg-white rounded-lg border p-4">
              <ActivityLog listId={list.id} />
            </div>
          )}
        </div>
      </div>

      {/* Sidebar — Members */}
      {list.is_shared && list.members && (
        <div className="w-64 shrink-0">
          <div className="bg-white rounded-lg border p-4 sticky top-6">
            <MemberList listId={list.id} members={list.members} ownerId={list.owner_id} />
            {isOwner && list.members.length < 3 && (
              <button
                onClick={() => setShowAddMember(true)}
                className="mt-3 w-full text-sm text-indigo-600 hover:text-indigo-700 border border-indigo-200 rounded-lg px-3 py-2"
              >
                + Add Collaborator
              </button>
            )}
          </div>
        </div>
      )}

      {/* Non-shared list: add member shortcut */}
      {!list.is_shared && isOwner && (
        <div className="w-64 shrink-0">
          <div className="bg-white rounded-lg border p-4 sticky top-6">
            <p className="text-sm text-gray-500 mb-3">This is a personal list.</p>
            <button
              onClick={() => setShowAddMember(true)}
              className="w-full text-sm text-indigo-600 hover:text-indigo-700 border border-indigo-200 rounded-lg px-3 py-2"
            >
              Share with others
            </button>
          </div>
        </div>
      )}

      {/* Modals */}
      <TaskForm
        open={showTaskForm}
        onClose={() => setShowTaskForm(false)}
        onSubmit={handleCreateTask}
        members={list.members}
        isPending={createTask.isPending}
      />
      <TaskForm
        open={!!editingTask}
        onClose={() => setEditingTask(null)}
        onSubmit={handleUpdateTask}
        task={editingTask}
        members={list.members}
        isPending={updateTask.isPending}
      />
      <AddMemberModal
        listId={list.id}
        open={showAddMember}
        onClose={() => setShowAddMember(false)}
      />
    </div>
  );
}
