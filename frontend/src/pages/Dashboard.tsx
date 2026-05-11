import { useState } from 'react';
import { useLists } from '../hooks/useLists';
import ListCard from '../components/lists/ListCard';
import CreateListModal from '../components/lists/CreateListModal';

export default function Dashboard() {
  const { data: lists, isLoading } = useLists();
  const [showCreate, setShowCreate] = useState(false);

  return (
    <div>
      <div className="flex items-center justify-between mb-6">
        <h1 className="text-2xl font-bold text-gray-900">My Lists</h1>
        <button
          onClick={() => setShowCreate(true)}
          className="bg-indigo-600 text-white rounded-lg px-4 py-2 text-sm font-medium hover:bg-indigo-700"
        >
          + New List
        </button>
      </div>

      {isLoading ? (
        <div className="flex justify-center py-12">
          <div className="animate-spin rounded-full h-8 w-8 border-b-2 border-indigo-600" />
        </div>
      ) : lists && lists.length > 0 ? (
        <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
          {lists.map((list) => (
            <ListCard key={list.id} list={list} />
          ))}
        </div>
      ) : (
        <div className="text-center py-12">
          <p className="text-gray-500 mb-4">No lists yet. Create your first one!</p>
          <button
            onClick={() => setShowCreate(true)}
            className="bg-indigo-600 text-white rounded-lg px-4 py-2 text-sm font-medium hover:bg-indigo-700"
          >
            + New List
          </button>
        </div>
      )}

      <CreateListModal open={showCreate} onClose={() => setShowCreate(false)} />
    </div>
  );
}
