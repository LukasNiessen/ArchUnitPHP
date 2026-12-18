# Graph projection and cycles

Graph projections map the two endpoints of a dependency to labels. They retain the original
edges and evidence for each projected relationship. A null mapping omits that edge. The default
projection removes self-relationships while keeping their nodes. The standard mappings cover
files, folders, and external packages and support composition.

`GraphCycles::stronglyConnectedComponents()` uses iterative Tarjan search. The graph is represented
by sorted labels and deduplicated numeric adjacency lists. The strongly connected component search
runs in linear time in the size of that graph, including isolated vertices.

`GraphCycles::enumerate()` uses Johnson's blocked-path search within strongly connected components.
It returns simple directed cycles in deterministic order, starting at their smallest label and
repeating that label at the end. Reverse directions are distinct cycles. The default maximum is
1,000 cycles. When an additional cycle exists beyond the limit, the result records truncation.
Synthetic self-edges establish nodes and do not represent cycles. Real self-loops can be included
explicitly. Cycle enumeration costs depend on the number of cycles returned and can grow
substantially in densely connected graphs.
