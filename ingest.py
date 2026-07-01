import os
from langchain_community.document_loaders import DirectoryLoader, TextLoader
from langchain_text_splitters import RecursiveCharacterTextSplitter
from langchain_huggingface import HuggingFaceEmbeddings
from langchain_community.vectorstores import FAISS

def create_vector_db():
    if not os.path.exists('data'):
        os.makedirs('data')
        print("'data' yaratildi, ichiga fayl tashlang!")
        return

    loader = DirectoryLoader('data/', glob="./*.txt", loader_cls=TextLoader)
    documents = loader.load()
    
    if not documents:
        print("Xato: data ichida .txt fayllar yo'q!")
        return

    text_splitter = RecursiveCharacterTextSplitter(chunk_size=500, chunk_overlap=50)
    texts = text_splitter.split_documents(documents)

    embeddings = HuggingFaceEmbeddings(model_name="sentence-transformers/all-MiniLM-L6-v2")
    db = FAISS.from_documents(texts, embeddings)
    db.save_local("vector_db")
    print("Muvaffaqiyatli: vector_db yaratildi!")

if __name__ == "__main__":
    create_vector_db()
