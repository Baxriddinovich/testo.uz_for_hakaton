import uvicorn
from fastapi import FastAPI
from fastapi.responses import HTMLResponse
from pydantic import BaseModel
from langchain_ollama import OllamaLLM
from langchain_huggingface import HuggingFaceEmbeddings
from langchain_community.vectorstores import FAISS
from langchain_core.prompts import ChatPromptTemplate
from langchain_core.runnables import RunnablePassthrough
from langchain_core.output_parsers import StrOutputParser

app = FastAPI()

print("Modellar yuklanmoqda...")
# 1. Local Embedding
embeddings = HuggingFaceEmbeddings(model_name="sentence-transformers/all-MiniLM-L6-v2")

# 2. Vektor bazani yuklash
db = FAISS.load_local("vector_db", embeddings, allow_dangerous_deserialization=True)
retriever = db.as_retriever(search_kwargs={"k": 3})

# 3. Llama3 model
llm = OllamaLLM(model="llama3")

# 4. RAG Prompti
template = """Siz Oliy ta'lim vazirligi uchun aqlli yordamchisiz. 
Berilgan hujjatlar asosida savolga o'zbek tilida javob bering.
Agar hujjatlarda javob bo'lmasa, o'zingizdan to'qimang, 'Ma'lumot topilmadi' deng.

Hujjatlar:
{context}

Savol: {question}
Javob:"""
prompt = ChatPromptTemplate.from_template(template)

# 5. RAG Zanjiri (LCEL usuli - eng yangi va xatosiz yo'l)
def format_docs(docs):
    return "\n\n".join(doc.page_content for doc in docs)

rag_chain = (
    {"context": retriever | format_docs, "question": RunnablePassthrough()}
    | prompt
    | llm
    | StrOutputParser()
)

class Query(BaseModel):
    question: str

@app.post("/ask")
async def ask_ai(query: Query):
    try:
        response = rag_chain.invoke(query.question)
        return {"answer": response}
    except Exception as e:
        return {"answer": f"Xatolik: {str(e)}"}

@app.get("/", response_class=HTMLResponse)
async def home():
    try:
        with open("index.html", "r", encoding="utf-8") as f:
            return f.read()
    except:
        return "index.html topilmadi!"

if __name__ == "__main__":
    uvicorn.run(app, host="0.0.0.0", port=8000)
