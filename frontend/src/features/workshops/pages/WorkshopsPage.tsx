import { useNavigate } from 'react-router'
import { useWorkshops } from '../api/useWorkshops'
import { WorkshopCard } from '../components/WorkshopCard'

export function WorkshopsPage() {
  const navigate = useNavigate()
  const { data, isPending, isError } = useWorkshops()

  return (
    <section className="px-5 pt-14 pb-36">
      <h1 className="mb-7 text-[34px] font-extrabold tracking-tight">Workshops</h1>
      {isPending && <p className="text-muted">Chargement…</p>}
      {isError && <p className="text-danger">Impossible de charger les workshops.</p>}
      <div className="flex flex-col">
        {data?.map((w, i) => (
          <WorkshopCard
            key={w.id}
            workshop={w}
            index={i}
            onOpen={() => navigate(`/workshops/${w.slug}`)}
          />
        ))}
      </div>
    </section>
  )
}
